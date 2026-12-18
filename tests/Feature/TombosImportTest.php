<?php

namespace Tests\Feature;

use App\Jobs\ImportTombosCsv as ImportTombosCsvJob;
use App\Models\TombosBff;
use App\Models\TombosImport;
use App\Models\User;
use App\Services\TombosImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TombosImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_deduplicates_batch_and_existing_barcodes(): void
    {
        TombosBff::factory()->create(['barcode' => 'EXISTENTE']);

        $result = app(TombosImportService::class)->insertBatch([
            ['barcode' => 'NOVO-1', 'tombo' => 'T1', 'classificacao' => 'CDU 1', 'titulo' => 'Livro 1'],
            ['barcode' => 'NOVO-1', 'tombo' => 'T2', 'classificacao' => 'CDU 2', 'titulo' => 'Livro 2'],
            ['barcode' => 'NOVO-2', 'tombo' => '', 'classificacao' => '', 'titulo' => ''],
            ['barcode' => 'EXISTENTE', 'tombo' => 'T3'],
            ['barcode' => '', 'tombo' => 'IGNORADO'],
        ]);

        $this->assertSame(2, $result['inserted']);
        $this->assertSame(3, $result['skipped']);
        $this->assertDatabaseCount('tombos_bff', 3);
        $this->assertDatabaseHas('tombos_bff', [
            'barcode' => 'NOVO-1',
            'tombo' => 'T1',
            'classificacao' => 'CDU 1',
        ]);
        $this->assertDatabaseHas('tombos_bff', [
            'barcode' => 'NOVO-2',
            'tombo' => 'NOVO-2',
            'classificacao' => null,
            'titulo' => null,
        ]);
    }

    public function test_admin_can_import_csv_through_http_endpoint(): void
    {
        $admin = User::factory()->create(['setor' => 'STL']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        Storage::fake('local');
        Bus::fake();

        $csv = <<<'CSV'
barcode,tombo,classificacao,titulo
31000000001,123,CDU 821,Livro A
31000000002,456,CDU 822,Livro B
31000000002,456,CDU 822,Livro B
CSV;

        $file = UploadedFile::fake()->createWithContent('tombos.csv', $csv);

        $response = $this->actingAs($admin)
            ->withHeader('Accept', 'application/json')
            ->post('/tombos-bff/import', ['csv_file' => $file])
            ->assertAccepted();

        $import = TombosImport::firstOrFail();
        $response->assertJsonPath('status_url', route('tombos-bff.import', ['import' => $import->id]));
        Bus::assertDispatched(ImportTombosCsvJob::class);
        $this->assertDatabaseHas('tombos_imports', ['id' => $import->id, 'status' => 'queued']);
        $this->getJson(route('tombos-bff.import-status', $import))
            ->assertOk()
            ->assertJson(['status' => 'queued', 'progress' => 0]);

        (new ImportTombosCsvJob($import->id))->handle();
        $this->assertDatabaseCount('tombos_bff', 2);
        $this->assertDatabaseHas('tombos_imports', [
            'id' => $import->id,
            'status' => 'completed',
            'processed_bytes' => $import->total_bytes,
        ]);
        $this->assertDatabaseHas('tombos_bff', ['barcode' => '31000000001']);
        $this->assertDatabaseHas('tombos_bff', ['barcode' => '31000000002']);
    }

    public function test_admin_sees_full_replacement_warning_and_progress_ui(): void
    {
        $admin = User::factory()->create(['setor' => 'STL']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($admin)
            ->get('/tombos-bff/import')
            ->assertOk()
            ->assertSee('substitui toda a base atual')
            ->assertSee('Enviando o arquivo')
            ->assertSee(route('dashboard'), false)
            ->assertSee('Redirecionando para a dashboard')
            ->assertSee('id="import-progress"', false);
    }

    public function test_admin_imports_csv_in_batches_and_skips_duplicates_across_batches(): void
    {
        $admin = User::factory()->create(['setor' => 'STL']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        Storage::fake('local');
        Bus::fake();
        TombosBff::factory()->create(['barcode' => 'REMOVIDO-NA-SUBSTITUICAO']);

        $rows = ['barcode,tombo,classificacao,titulo'];
        for ($i = 1; $i <= 501; $i++) {
            $rows[] = "BATCH-{$i},{$i},CDU 821,Livro {$i}";
        }
        $rows[] = 'BATCH-1,1,CDU 821,Livro duplicado';

        $file = UploadedFile::fake()->createWithContent('tombos.csv', implode("\n", $rows));

        $this->actingAs($admin)
            ->post('/tombos-bff/import', ['csv_file' => $file])
            ->assertRedirect();

        $import = TombosImport::firstOrFail();
        $this->assertDatabaseHas('tombos_bff', ['barcode' => 'REMOVIDO-NA-SUBSTITUICAO']);
        (new ImportTombosCsvJob($import->id))->handle();
        $this->assertDatabaseCount('tombos_bff', 501);
        $this->assertDatabaseMissing('tombos_bff', ['barcode' => 'REMOVIDO-NA-SUBSTITUICAO']);
        $this->assertDatabaseHas('tombos_imports', [
            'id' => $import->id,
            'status' => 'completed',
            'imported_rows' => 501,
            'skipped_rows' => 1,
        ]);
    }

    public function test_csv_command_imports_rows_with_bom_and_duplicate_barcodes(): void
    {
        $path = sys_get_temp_dir().'/tombos-import-command.csv';
        file_put_contents(
            $path,
            "\xEF\xBB\xBFBarcode,Tombo,Classificacao,Titulo\n"
            ."31000000021,021,CDU 100,Livro CSV\n"
            ."31000000021,021,CDU 100,Livro CSV\n"
            ."31000000022,022,CDU 200,Livro CSV 2\n"
        );

        $this->artisan('import:tombos-csv', ['file' => $path])
            ->assertExitCode(0);

        $this->assertDatabaseCount('tombos_bff', 2);
        $this->assertDatabaseHas('tombos_bff', [
            'barcode' => '31000000021',
            'tombo' => '021',
            'classificacao' => 'CDU 100',
            'titulo' => 'Livro CSV',
        ]);

        @unlink($path);
    }

    public function test_import_rejects_csv_without_barcode_or_tombo_column(): void
    {
        $admin = User::factory()->create(['setor' => 'STL']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        Storage::fake('local');
        Bus::fake();

        $file = UploadedFile::fake()->createWithContent(
            'invalido.csv',
            "codigo,descricao\n123,Teste\n"
        );

        $this->actingAs($admin)
            ->post('/tombos-bff/import', ['csv_file' => $file])
            ->assertRedirect();

        $import = TombosImport::firstOrFail();
        $existing = TombosBff::factory()->create(['barcode' => 'BASE-PRESERVADA']);
        try {
            (new ImportTombosCsvJob($import->id))->handle();
            $this->fail('A importação deveria rejeitar cabeçalho inválido.');
        } catch (\RuntimeException $exception) {
            (new ImportTombosCsvJob($import->id))->failed($exception);
        }

        $this->assertDatabaseHas('tombos_bff', ['id' => $existing->id]);
        $this->assertDatabaseHas('tombos_imports', ['id' => $import->id, 'status' => 'failed']);
    }

    public function test_excel_command_imports_only_existing_schema_columns(): void
    {
        $path = sys_get_temp_dir().'/tombos-import-test.xlsx';

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            ['barcode', 'tombo', 'classificacao', 'titulo'],
            ['31000000011', '111', 'CDU 900', 'Livro Excel'],
        ]);
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        $this->artisan('import:tombos', ['file' => $path])
            ->assertExitCode(0);

        $this->assertDatabaseHas('tombos_bff', [
            'barcode' => '31000000011',
            'tombo' => '111',
            'classificacao' => 'CDU 900',
            'titulo' => 'Livro Excel',
        ]);

        @unlink($path);
    }
}
