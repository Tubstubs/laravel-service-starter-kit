<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\ExportFormat;
use App\Models\User;
use App\Support\ListExport;
use App\Support\PdfTable;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Generator;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Writes a list to an Excel or PDF file, stamped with its filters, who exported it and when,
 * and records the export in the audit trail. The caller checks lists.export and builds the list
 * inside the person's reach.
 */
class ListExportService
{
    /** Excel's own names for the date formats of ListExport. */
    private const EXCEL_FORMATS = [
        ListExport::DATE => 'mmm d, yyyy',
        ListExport::MONTH => 'mmm yyyy',
        ListExport::DATE_TIME => 'mmm d, yyyy, h:mm AM/PM',
    ];

    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @throws ValidationException when the list is too long for the file
     */
    public function download(ListExport $list, ExportFormat $format, User $user): Response
    {
        $this->checkLength($list->total, $format);
        $now = CarbonImmutable::now();

        $stamp = [
            'Filters' => $list->filters === [] ? 'None' : implode(' · ', array_map(fn (string $label, string $words): string => "{$label}: {$words}", array_keys($list->filters), $list->filters)),
            'Exported by' => "{$user->name}, {$now->format(ListExport::DATE_TIME)}",
            'Rows' => number_format($list->total),
        ];

        $file = match ($format) {
            ExportFormat::Excel => $this->excel($list, $stamp),
            ExportFormat::Pdf => $this->pdf($list, $stamp),
        };

        // The filters stay out of the reason: a search can name someone the reader of the trail may not see.
        $this->audit->recordNow(AuditEvent::Exported, $user, reason: "Exported {$list->title} to {$format->label()}, ".number_format($list->total).' '.Str::plural('row', $list->total));

        $response = response($file, 200, [
            'Content-Type' => $format->mimeType(),
            'Content-Disposition' => 'attachment; filename="'.Str::slug($list->title)."-{$now->format('Y-m-d')}.{$format->extension()}\"",
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPrivate();

        return $response;
    }

    /**
     * @throws ValidationException
     */
    private function checkLength(int $rows, ExportFormat $format): void
    {
        $most = config()->integer("exports.max_rows.{$format->value}");

        if ($rows > $most) {
            $advice = $format === ExportFormat::Pdf ? 'Narrow the list with filters, or export it to Excel.' : 'Narrow the list with filters first.';

            throw ValidationException::withMessages([
                'export' => 'This list has '.number_format($rows)." rows and {$format->label()} files hold up to ".number_format($most).". {$advice}",
            ]);
        }
    }

    /**
     * @param  array<string, string>  $stamp
     */
    private function excel(ListExport $list, array $stamp): string
    {
        // Scratch files go to private storage: the system temp folder can be read-only on Windows.
        $folder = storage_path('app/private/exports');
        File::ensureDirectoryExists($folder);
        $path = $folder.'/'.Str::uuid()->toString().'.xlsx';
        $bold = (new Style)->withFontBold(true);
        $headingRow = count($stamp) + 3;

        try {
            $writer = new Writer(new Options(tempFolder: $folder));
            $writer->openToFile($path);
            $sheet = $writer->getCurrentSheet();
            // Excel refuses these characters in a sheet's name, and more than 31 letters.
            $sheet->setName(Str::limit(str_replace(['\\', '/', '?', '*', ':', '[', ']'], ' ', $list->title), 31, ''));
            $sheet->setSheetView(new SheetView(freezeRow: $headingRow + 1));

            foreach (array_values($list->columns) as $index => $column) {
                $sheet->setColumnWidth($column['width'], $index + 1);
            }

            $writer->addRow(new Row([new StringCell($list->title, $bold->withFontSize(14))]));

            foreach ($this->about($stamp) as $line) {
                $writer->addRow(new Row([new StringCell($line)]));
            }

            $writer->addRow(new Row([]));
            $writer->addRow(new Row(array_map(fn (string $heading): Cell => new StringCell($heading, $bold), array_keys($list->columns))));

            $formats = array_map(
                fn (array $column): Style => (new Style)->withFormat(self::EXCEL_FORMATS[$column['format'] ?? ListExport::DATE]),
                array_values($list->columns),
            );

            foreach ($list->rows as $row) {
                $writer->addRow(new Row(array_map($this->cell(...), $row, $formats)));
            }

            $writer->close();

            return File::get($path);
        } finally {
            File::delete($path);
        }
    }

    /** Text is always a text cell, so a name that starts with "=" is never run as a formula (OWASP, CSV injection). */
    private function cell(int|string|DateTimeInterface|null $value, Style $date): Cell
    {
        return match (true) {
            is_int($value) => new NumericCell($value),
            $value instanceof DateTimeInterface => new DateTimeCell($value, $date),
            default => new StringCell((string) $value),
        };
    }

    /**
     * @param  array<string, string>  $stamp
     */
    private function pdf(ListExport $list, array $stamp): string
    {
        $table = new PdfTable(array_keys($list->columns), array_map(fn (array $column): int => $column['width'], $list->columns));
        $formats = array_map(fn (array $column): string => $column['format'] ?? ListExport::DATE, array_values($list->columns));

        $rows = (function () use ($list, $formats): Generator {
            foreach ($list->rows as $row) {
                yield array_map(fn (int|string|DateTimeInterface|null $value, string $format): string => $value instanceof DateTimeInterface ? $value->format($format) : (string) $value, $row, $formats);
            }
        })();

        return $table->draw($list->title, $this->about($stamp), $rows);
    }

    /**
     * @param  array<string, string>  $stamp
     * @return list<string>
     */
    private function about(array $stamp): array
    {
        return array_map(fn (string $label, string $words): string => "{$label}: {$words}", array_keys($stamp), $stamp);
    }
}
