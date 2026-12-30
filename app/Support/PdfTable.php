<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Canvas;
use Dompdf\CanvasFactory;
use Dompdf\FontMetrics;

/**
 * Draws a long table on A4 landscape pages, with the headings and page numbers on every page.
 *
 * It draws on dompdf's canvas row by row. Laying the same table out from HTML takes dompdf about 1 MB a
 * row, so a list of a few hundred rows runs out of memory.
 */
final class PdfTable
{
    private const MARGIN = 30.0;

    /** Room under the last row for the page number. */
    private const FOOTER = 20.0;

    private const SIZE = 7.5;

    private const LINE_HEIGHT = 9.5;

    /** Space around the text of a cell. */
    private const PADDING = 3.0;

    private readonly Canvas $canvas;

    private readonly FontMetrics $metrics;

    /** @var list<float> */
    private readonly array $widths;

    private float $y = self::MARGIN;

    /**
     * @param  list<string>  $headings
     * @param  array<int>  $widths  how wide the columns are next to each other, one for each heading
     */
    public function __construct(private readonly array $headings, array $widths)
    {
        // Keep only the letters used, or every file carries the whole font.
        $dompdf = Pdf::setOption('isFontSubsettingEnabled', true)->getDomPDF();
        $this->canvas = CanvasFactory::get_instance($dompdf, 'a4', 'landscape');
        $this->metrics = $dompdf->getFontMetrics();
        $this->widths = $this->share(array_values($widths));
    }

    /**
     * The whole file: a title, some lines about it, then the table.
     *
     * @param  list<string>  $about
     * @param  iterable<list<string>>  $rows
     */
    public function draw(string $title, array $about, iterable $rows): string
    {
        $this->canvas->add_info('Title', $title);
        $this->text(self::MARGIN, $this->y, $title, 14, bold: true);
        $this->y += 20;

        foreach ($about as $words) {
            foreach ($this->wrap($words, $this->room()) as $line) {
                $this->text(self::MARGIN, $this->y, $line);
                $this->y += self::LINE_HEIGHT + 1;
            }
        }

        $this->y += 6;
        $this->headingRow();

        foreach ($rows as $row) {
            $this->row($row);
        }

        $this->canvas->page_text($this->canvas->get_width() - 85, $this->canvas->get_height() - 25, 'Page {PAGE_NUM} of {PAGE_COUNT}', $this->font('', false), self::SIZE);

        return $this->canvas->output();
    }

    private function headingRow(): void
    {
        $this->cells($this->headings, bold: true);
        $this->rule(1.0);
    }

    /**
     * A row moves to the next page whole, unless it is longer than a page.
     *
     * @param  list<string>  $cells
     */
    private function row(array $cells): void
    {
        $this->cells($cells);
        $this->rule(0.25);
    }

    /**
     * @param  list<string>  $cells
     */
    private function cells(array $cells, bool $bold = false): void
    {
        $lines = array_map(fn (string $text, float $width): array => $this->wrap($text, $width - 2 * self::PADDING, $bold), $cells, $this->widths);
        $count = max(1, ...array_map(count(...), $lines));

        if (! $bold && $this->y + $count * self::LINE_HEIGHT + 2 * self::PADDING > $this->bottom()) {
            $this->nextPage();
        }

        $this->y += self::PADDING;

        for ($line = 0; $line < $count; $line++) {
            if ($this->y + self::LINE_HEIGHT > $this->bottom()) {
                $this->nextPage();
            }

            $x = self::MARGIN;

            foreach ($this->widths as $column => $width) {
                $this->text($x + self::PADDING, $this->y, $lines[$column][$line] ?? '', bold: $bold);
                $x += $width;
            }

            $this->y += self::LINE_HEIGHT;
        }

        $this->y += self::PADDING;
    }

    private function nextPage(): void
    {
        $this->canvas->new_page();
        $this->y = self::MARGIN;
        $this->headingRow();
    }

    private function rule(float $thickness): void
    {
        $this->canvas->line(self::MARGIN, $this->y, self::MARGIN + $this->room(), $this->y, [0, 0, 0], $thickness);
    }

    private function text(float $x, float $y, string $text, float $size = self::SIZE, bool $bold = false): void
    {
        if ($text !== '') {
            $this->canvas->text($x, $y, $text, $this->font($text, $bold), $size);
        }
    }

    /**
     * The page's width shared out by $widths, but no column narrower than the longest word of its
     * heading: what those need comes off the others.
     *
     * @param  list<int>  $widths
     * @return list<float>
     */
    private function share(array $widths): array
    {
        $least = array_map(fn (string $heading): float => 2 * self::PADDING + 0.5 + max(array_map(
            fn (string $word): float => $this->metrics->getTextWidth($word, $this->font($word, true), self::SIZE),
            explode(' ', $heading),
        )), $this->headings);
        $fixed = [];

        do {
            $scale = ($this->room() - array_sum($fixed)) / max(1, array_sum(array_diff_key($widths, $fixed)));
            $tooNarrow = array_filter(array_diff_key($least, $fixed), fn (float $needed, int $column): bool => ($widths[$column] ?? 0) * $scale < $needed, ARRAY_FILTER_USE_BOTH);
            $fixed += $tooNarrow;
        } while ($tooNarrow !== []);

        return array_map(fn (int $width, int $column): float => $fixed[$column] ?? $width * $scale, $widths, array_keys($widths));
    }

    /**
     * The lines $text takes in $width, broken at spaces, and inside a word only when it is too long by itself.
     *
     * @return non-empty-list<string>
     */
    private function wrap(string $text, float $width, bool $bold = false): array
    {
        $font = $this->font($text, $bold);
        $fits = fn (string $line): bool => $this->metrics->getTextWidth($line, $font, self::SIZE) <= $width;

        if (! str_contains($text, "\n") && $fits($text)) {
            return [$text];
        }

        $lines = [];

        foreach (preg_split('/\R/u', $text) ?: [''] as $paragraph) {
            $line = '';

            foreach (preg_split('/ +/', trim($paragraph)) ?: [] as $word) {
                if ($line !== '' && $fits("{$line} {$word}")) {
                    $line .= " {$word}";

                    continue;
                }

                if ($line !== '') {
                    $lines[] = $line;
                }

                while (! $fits($word) && mb_strlen($word) > 1) {
                    $length = mb_strlen($word) - 1;

                    while ($length > 1 && ! $fits(mb_substr($word, 0, $length))) {
                        $length--;
                    }

                    $lines[] = mb_substr($word, 0, $length);
                    $word = mb_substr($word, $length);
                }

                $line = $word;
            }

            $lines[] = $line;
        }

        return $lines;
    }

    private function font(string $text, bool $bold): string
    {
        return (string) $this->metrics->getFont($this->family($text), $bold ? 'bold' : 'normal');
    }

    /**
     * The core font when it can print every letter, otherwise DejaVu, which has more of them (such as the peso sign).
     */
    private function family(string $text): string
    {
        $legacy = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');

        return mb_convert_encoding($legacy, 'UTF-8', 'Windows-1252') === $text ? 'Helvetica' : 'DejaVu Sans';
    }

    private function room(): float
    {
        return $this->canvas->get_width() - 2 * self::MARGIN;
    }

    private function bottom(): float
    {
        return $this->canvas->get_height() - self::MARGIN - self::FOOTER;
    }
}
