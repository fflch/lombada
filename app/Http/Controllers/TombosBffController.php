<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTombosBffRequest;
use App\Jobs\ImportTombosCsv as ImportTombosCsvJob;
use App\Models\TombosBff;
use App\Models\TombosImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class TombosBffController extends Controller
{
    public function index(Request $request)
    {
        $query = TombosBff::query();

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('barcode', 'like', "%{$search}%")
                    ->orWhere('tombo', 'like', "%{$search}%")
                    ->orWhere('classificacao', 'like', "%{$search}%")
                    ->orWhere('titulo', 'like', "%{$search}%");
            });
        }

        if ($request->has('setor') && $request->setor) {
            $query->where('classificacao', 'like', "%{$request->setor}%");
        }

        $tombos = $query->orderBy('created_at', 'desc')->paginate(50);

        return view('tombos-bff.index', compact('tombos'));
    }

    public function create()
    {
        return view('tombos-bff.create');
    }

    public function store(StoreTombosBffRequest $request)
    {
        TombosBff::create($request->validated());

        return redirect()->route('tombos-bff.index')
            ->with('success', 'Tombo cadastrado com sucesso!');
    }

    public function show(TombosBff $tombo)
    {
        return view('tombos-bff.show', compact('tombo'));
    }

    public function edit(TombosBff $tombo)
    {
        return view('tombos-bff.edit', compact('tombo'));
    }

    public function update(StoreTombosBffRequest $request, TombosBff $tombo)
    {
        $tombo->update($request->validated());

        return redirect()->route('tombos-bff.index')
            ->with('success', 'Tombo atualizado com sucesso!');
    }

    public function destroy(TombosBff $tombo)
    {
        $tombo->delete();

        return redirect()->route('tombos-bff.index')
            ->with('success', 'Tombo excluído com sucesso!');
    }

    public function import(Request $request)
    {
        $import = null;
        if ($request->filled('import')) {
            $import = TombosImport::findOrFail($request->query('import'));
            abort_unless($import->user_id === $request->user()->id, 403);
        }

        return view('tombos-bff.import', compact('import'));
    }

    public function processImport(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:512000',
        ]);

        $file = $request->file('csv_file');
        $importId = (string) Str::uuid();
        $filePath = $file->storeAs('tombos-imports', "{$importId}.csv", 'local');
        if ($filePath === false) {
            throw new RuntimeException('Não foi possível armazenar o arquivo enviado para importação.');
        }

        $import = TombosImport::create([
            'id' => $importId,
            'user_id' => $request->user()->id,
            'status' => 'queued',
            'file_path' => $filePath,
            'total_bytes' => $file->getSize(),
        ]);

        try {
            ImportTombosCsvJob::dispatch($import->id)
                ->onConnection('database')
                ->onQueue('tombos-imports');
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($filePath);
            $import->delete();

            throw $exception;
        }

        $statusUrl = route('tombos-bff.import', ['import' => $import->id]);

        if ($request->expectsJson()) {
            return response()->json(['status_url' => $statusUrl], 202);
        }

        return redirect($statusUrl);
    }

    public function importStatus(Request $request, TombosImport $import)
    {
        abort_unless($import->user_id === $request->user()->id, 403);

        $progress = match ($import->status) {
            'completed' => 100,
            'publishing' => 99,
            'processing' => $import->total_bytes > 0
                ? min(99, (int) floor($import->processed_bytes / $import->total_bytes * 100))
                : 0,
            default => 0,
        };

        return response()->json([
            'status' => $import->status,
            'progress' => $progress,
            'processed_rows' => $import->processed_rows,
            'imported_rows' => $import->imported_rows,
            'skipped_rows' => $import->skipped_rows,
            'error' => $import->error,
        ]);
    }
}
