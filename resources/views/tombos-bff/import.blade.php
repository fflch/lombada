@extends('layouts.app')

@section('page-content')
<div class="row mb-4">
    <div class="col">
        <h1 class="h3 mb-0">
            <i class="fas fa-file-import me-2 text-success"></i> Importar Tombos
        </h1>
        <p class="text-muted mt-1">Importe tombos a partir de um arquivo CSV.</p>
    </div>
</div>

<hr class="my-4">

<div class="alert alert-info">
    <i class="fas fa-info-circle me-2"></i>
    <strong>Formato esperado do CSV:</strong> A primeira linha deve conter os cabeçalhos: <code>barcode,tombo,classificacao,titulo</code>
</div>

<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle me-2"></i>
    Esta operação substitui toda a base atual pela do arquivo. A base atual só é trocada depois
    que o CSV inteiro for validado e preparado; se houver erro, os dados atuais são mantidos.
</div>

<div
    id="import-progress"
    class="card mb-4 @unless($import) d-none @endunless"
    @if($import)
        data-status-url="{{ route('tombos-bff.import-status', $import) }}"
        data-status="{{ $import->status }}"
    @endif
>
    <div class="card-body">
        <h2 class="h5">Progresso da importação</h2>
        <p id="import-status-text" role="status" aria-live="polite">
            @if($import) Consultando o andamento... @endif
        </p>
        <div class="progress" role="progressbar" aria-label="Progresso da importação" aria-valuemin="0" aria-valuemax="100">
            <div id="import-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%">0%</div>
        </div>
        <p id="import-result" class="mt-3 mb-0"></p>
    </div>
</div>

<form
    id="import-form"
    action="{{ route('tombos-bff.process-import') }}"
    method="POST"
    enctype="multipart/form-data"
    @if($import && in_array($import->status, ['queued', 'processing', 'publishing'], true)) class="d-none" @endif
>
    @csrf

    <div class="mb-3">
        <label for="csv_file" class="form-label">Arquivo CSV <span class="text-danger">*</span></label>
        <input type="file" class="form-control @error('csv_file') is-invalid @enderror" id="csv_file" name="csv_file" accept=".csv,.txt" required>
        @error('csv_file')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        @if(session('error'))
            <div class="alert alert-danger mt-2 mb-0">
                <i class="fas fa-times-circle me-2"></i> {{ session('error') }}
            </div>
        @endif
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success">
            <i class="fas fa-upload me-2"></i> Importar
        </button>
        <a href="{{ route('tombos-bff.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Voltar
        </a>
    </div>
</form>

<div class="mt-5">
    <h5>Exemplo de formato CSV:</h5>
    <pre class="bg-light p-3 border rounded">barcode,tombo,classificacao,titulo
123456,123456,BCI FFLCH 08.09.01.04,Livro sobre história
789012,789012,BCI FFLCH 05.10.02.01,Obras de filosofia</pre>
</div>
@endsection

@section('javascripts_bottom')
    @parent
    <script>
        (() => {
            const panel = document.getElementById('import-progress');
            const statusText = document.getElementById('import-status-text');
            const progressBar = document.getElementById('import-progress-bar');
            const result = document.getElementById('import-result');
            const form = document.getElementById('import-form');
            const submitButton = form.querySelector('button[type="submit"]');
            const dashboardUrl = @json(route('dashboard'));
            const terminalStates = ['completed', 'failed'];
            let uploading = false;

            const setProgress = (progress) => {
                const value = Math.max(0, Math.min(100, progress));
                progressBar.style.width = `${value}%`;
                progressBar.textContent = `${value}%`;
                progressBar.setAttribute('aria-valuenow', value);
            };

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                uploading = true;
                submitButton.disabled = true;
                panel.classList.remove('d-none');
                result.textContent = '';
                statusText.textContent = 'Enviando o arquivo...';
                setProgress(0);

                const request = new XMLHttpRequest();
                request.open('POST', form.action);
                request.setRequestHeader('Accept', 'application/json');
                request.upload.addEventListener('progress', (progressEvent) => {
                    if (progressEvent.lengthComputable) {
                        setProgress(Math.floor(progressEvent.loaded / progressEvent.total * 100));
                        statusText.textContent = `Enviando o arquivo: ${progressBar.textContent}`;
                    }
                });
                request.addEventListener('load', () => {
                    if (request.status === 202) {
                        window.location.href = JSON.parse(request.responseText).status_url;
                        return;
                    }

                    let message = 'Não foi possível enviar o arquivo. Verifique o CSV e tente novamente.';
                    try {
                        const response = JSON.parse(request.responseText);
                        message = response.message || Object.values(response.errors || {}).flat()[0] || message;
                    } catch (error) {
                        if (request.status >= 500) {
                            message = 'O servidor não conseguiu iniciar a importação. Tente novamente.';
                        }
                    }

                    statusText.textContent = 'Envio não concluído.';
                    result.className = 'mt-3 mb-0 alert alert-danger';
                    result.textContent = message;
                    submitButton.disabled = false;
                    uploading = false;
                });
                request.addEventListener('error', () => {
                    statusText.textContent = 'Falha de comunicação durante o envio.';
                    result.className = 'mt-3 mb-0 alert alert-danger';
                    result.textContent = 'Verifique sua conexão e tente enviar o arquivo novamente.';
                    submitButton.disabled = false;
                    uploading = false;
                });
                request.send(new FormData(form));
            });

            if (!panel.dataset.statusUrl) {
                return;
            }

            const poll = async () => {
                if (uploading) {
                    return;
                }

                try {
                    const response = await fetch(panel.dataset.statusUrl, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error('Não foi possível consultar o andamento da importação.');
                    }

                    const data = await response.json();
                    setProgress(data.progress);

                    if (data.status === 'queued') {
                        statusText.textContent = 'Importação na fila. Aguardando início...';
                    } else if (data.status === 'processing') {
                        statusText.textContent = `Analisando o arquivo: ${data.processed_rows.toLocaleString('pt-BR')} registros válidos encontrados.`;
                    } else if (data.status === 'publishing') {
                        statusText.textContent = 'Arquivo preparado. Substituindo a base com segurança...';
                    } else if (data.status === 'completed') {
                        statusText.textContent = 'Importação concluída. Redirecionando para a dashboard...';
                        progressBar.classList.remove('progress-bar-animated');
                        result.className = 'mt-3 mb-0 alert alert-success';
                        result.textContent = `Importados: ${data.imported_rows.toLocaleString('pt-BR')}; duplicados ignorados: ${data.skipped_rows.toLocaleString('pt-BR')}.`;
                        window.setTimeout(() => {
                            window.location.href = dashboardUrl;
                        }, 1500);
                    } else if (data.status === 'failed') {
                        statusText.textContent = 'Não foi possível concluir a importação.';
                        progressBar.classList.remove('progress-bar-animated');
                        progressBar.classList.add('bg-danger');
                        result.className = 'mt-3 mb-0 alert alert-danger';
                        result.textContent = data.error || 'A base atual foi mantida. Verifique o arquivo e tente novamente.';
                        form.classList.remove('d-none');
                    }

                    panel.dataset.status = data.status;
                    if (!terminalStates.includes(data.status)) {
                        window.setTimeout(poll, 1500);
                    }
                } catch (error) {
                    statusText.textContent = error.message;
                    window.setTimeout(poll, 5000);
                }
            };

            poll();
        })();
    </script>
@endsection