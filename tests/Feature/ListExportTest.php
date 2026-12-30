<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->travelTo('2027-03-05 15:15:00');
    $this->staff = User::factory()->withRole('Staff')->create(['name' => 'Helen Reyes']);
});

/**
 * @param  array<string, mixed>  $query
 */
function exportList(User $viewer, string $route, string $format = 'excel', array $query = []): TestResponse
{
    return test()->actingAs($viewer)->getJson(route($route, ['format' => $format, ...$query]));
}

/**
 * The lines of an exported Excel file: the stamp, the headings, then the rows, each with its headings.
 *
 * @return array{stamp: list<string>, rows: list<array<string, mixed>>}
 */
function readExport(TestResponse $response): array
{
    $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
    file_put_contents($path, $response->assertOk()->getContent());

    $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
    $reader->open($path);
    $lines = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $lines[] = $row->toArray();
        }
    }

    $reader->close();
    unlink($path);

    // Title, filters, who and when, rows, an empty line, then the headings.
    $headings = $lines[5];

    return [
        'stamp' => array_column(array_slice($lines, 0, 4), 0),
        'rows' => array_map(fn (array $row): array => array_combine($headings, array_pad($row, count($headings), '')), array_slice($lines, 6)),
    ];
}

test('exporting needs lists.export besides opening the list', function () {
    Role::findOrCreate('Viewer')->syncPermissions([Permission::CategoriesView]);

    exportList(User::factory()->withRole('Viewer')->create(), 'categories.export')->assertForbidden();
});

test('a file has every matching row in the order on screen, with its filters, person and time', function () {
    Category::factory()->count(30)->sequence(fn ($sequence) => ['name' => sprintf('Supplies %02d', $sequence->index)])->create(['is_active' => true]);
    Category::factory()->create(['name' => 'Supplies old', 'is_active' => false]);
    Category::factory()->create(['name' => 'Equipment', 'is_active' => true]);

    $file = readExport(exportList($this->staff, 'categories.export', query: [
        'search' => 'Supplies', 'filter' => ['status' => '1'], 'sort' => '-name', 'page' => 2, 'per_page' => 10,
    ]));

    expect(array_column($file['rows'], 'Name'))->toBe(array_map(fn (int $number): string => sprintf('Supplies %02d', $number), range(29, 0)))
        ->and($file['stamp'])->toBe([
            'Categories',
            'Filters: Search: Supplies · Status: Active',
            'Exported by: Helen Reyes, Mar 5, 2027, 3:15 PM',
            'Rows: 30',
        ]);
});

test('text that looks like a formula stays text', function () {
    Category::factory()->create(['name' => '=HYPERLINK("http://x.test","Pay")']);

    $path = tempnam(sys_get_temp_dir(), 'export');
    file_put_contents($path, exportList($this->staff, 'categories.export')->getContent());
    $zip = new ZipArchive;
    $zip->open($path);
    $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    unlink($path);

    expect($sheet)->toContain('=HYPERLINK(')->not->toContain('<f>');
});

test('a long list becomes a PDF of several pages', function () {
    // The peso sign is not in the PDF's core font, so this also covers the fallback font.
    Category::factory()->count(60)->sequence(fn ($sequence) => ['name' => "Peña ₱ {$sequence->index}"])->create();

    $response = exportList($this->staff, 'categories.export', 'pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');

    expect((string) $response->getContent())->toStartWith('%PDF-')
        ->and(preg_match_all('~/Type /Page\b~', (string) $response->getContent()))->toBeGreaterThan(1);
});

test('files are private and named after the list and the day', function () {
    $response = exportList($this->staff, 'categories.export')->assertOk();

    expect($response->headers->get('Content-Disposition'))->toBe('attachment; filename="categories-2027-03-05.xlsx"')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store', 'private');
});

test('a list longer than one batch keeps its order and repeats nothing', function () {
    Category::query()->insert(array_map(fn (int $number): array => ['name' => sprintf('Item %04d', $number), 'is_active' => true], range(1, 1001)));

    $names = array_column(readExport(exportList($this->staff, 'categories.export'))['rows'], 'Name');

    expect($names)->toBe(array_map(fn (int $number): string => sprintf('Item %04d', $number), range(1, 1001)));
});

test('entries that are private on screen stay private in the file', function () {
    Role::findOrCreate('Auditor')->syncPermissions([Permission::AuditView, Permission::ListsExport]);
    $this->actingAs($this->staff);
    $category = Category::factory()->create(['name' => 'Confidential']);

    $file = readExport(exportList(User::factory()->withRole('Auditor')->create(), 'admin.audit-trail.export', query: ['filter' => ['module' => 'categories']]));

    expect($file['rows'][0])->toMatchArray(['Record' => "No. {$category->id}", 'What Changed' => 'Private', 'Who' => 'Helen Reyes'])
        ->and(json_encode($file))->not->toContain('Confidential');
});

test('every export is in the audit trail, without what was searched for', function () {
    Category::factory()->count(2)->sequence(['name' => 'Santos A'], ['name' => 'Santos B'])->create();

    exportList($this->staff, 'categories.export', 'pdf', ['search' => 'Santos'])->assertOk();

    $log = AuditLog::query()->where('event', AuditEvent::Exported)->sole();

    expect($log->user_id)->toBe($this->staff->id)
        ->and($log->reason)->toBe('Exported Categories to PDF, 2 rows');
});

test('a list too long for the file is refused with what to do, and nothing is recorded', function (string $format, string $message) {
    config()->set("exports.max_rows.{$format}", 2);
    Category::factory()->count(3)->create();

    exportList($this->staff, 'categories.export', $format)->assertUnprocessable()->assertJsonPath('message', $message);

    expect(AuditLog::query()->where('event', AuditEvent::Exported)->exists())->toBeFalse();
})->with([
    'Excel' => ['excel', 'This list has 3 rows and Excel files hold up to 2. Narrow the list with filters first.'],
    'PDF' => ['pdf', 'This list has 3 rows and PDF files hold up to 2. Narrow the list with filters, or export it to Excel.'],
]);
