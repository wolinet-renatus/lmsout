@extends('layouts.admin')

@section('title', 'Wolinet AI Settings')

@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.settings.index') }}">{{ __('Settings') }}</a></div>
        <div class="breadcrumb-item active">{{ __('Wolinet AI Settings') }}</div>
    </div>
@endsection

@section('main-content')
    @php
        $defaultAiUrl = (string) config('out_ecosystem.wolinet_ai.base_url', '');
        $aiUrl = old('wolinet_ai_url', $resolved['base_url'] ?? $defaultAiUrl);
        $aiModel = old('wolinet_ai_model', $resolved['model'] ?? (string) config('out_ecosystem.wolinet_ai.model', 'Wolinet Max'));
        $knowledgeId = old('wolinet_knowledge_id', $resolved['knowledge_id'] ?? '');
        $hasKey = ! empty($resolved['api_key']);
    @endphp

    <div class="row">
        <div class="col-12 col-lg-8">
            <div class="card">
                <form action="{{ route('admin.settings.ai.update') }}" method="POST" autocomplete="off">
                    @csrf
                    @method('PUT')
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="fas fa-brain mr-2 text-primary"></i>{{ __('OUT SCLMS AI Configuration') }}</h4>
                        <span class="badge {{ $hasKey ? 'badge-success' : 'badge-secondary' }}">
                            {{ $hasKey ? __('API Key Stored') : __('No Key Saved') }}
                        </span>
                    </div>

                    <div class="card-body">
                        <div class="form-group">
                            <label class="font-weight-bold">{{ __('Wolinet AI Gateway URL') }}</label>
                            <input type="url" name="wolinet_ai_url" id="wolinetAiUrl"
                                   class="form-control @error('wolinet_ai_url') is-invalid @enderror"
                                   value="{{ $aiUrl }}" placeholder="{{ $defaultAiUrl }}" autocomplete="off" required>
                            <small class="form-text text-muted">{{ __('Endpoint for OUT SCLMS Academic AI Tutor, Course Builder, AI Studio, RAG, and Media tools.') }}</small>
                            @error('wolinet_ai_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">{{ __('Default AI Model') }}</label>
                                <div class="input-group">
                                    <select name="wolinet_ai_model" id="wolinetAiModel" class="form-control @error('wolinet_ai_model') is-invalid @enderror">
                                        @foreach ($wolinetModels as $key => $label)
                                            <option value="{{ $key }}" {{ $aiModel === $key ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                        @if (! array_key_exists($aiModel, $wolinetModels) && $aiModel !== '')
                                            <option value="{{ $aiModel }}" selected>{{ $aiModel }}</option>
                                        @endif
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-primary" id="syncWolinetModelsBtn" title="{{ __('Sync live models') }}">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </div>
                                </div>
                                @error('wolinet_ai_model')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">{{ __('Optional Knowledge Collection ID (RAG)') }}</label>
                                <input type="text" name="wolinet_knowledge_id"
                                       class="form-control @error('wolinet_knowledge_id') is-invalid @enderror"
                                       value="{{ $knowledgeId }}" placeholder="Leave blank unless using RAG collection"
                                       autocomplete="off" data-lpignore="true" data-1p-ignore>
                                @error('wolinet_knowledge_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label class="font-weight-bold">{{ __('Wolinet AI API Key') }}</label>
                            <input type="password" name="wolinet_ai_key" id="wolinetAiKey"
                                   class="form-control @error('wolinet_ai_key') is-invalid @enderror"
                                   value="" placeholder="{{ $hasKey ? __('Leave blank to keep stored API key') : __('Paste sk-wolinet-... API key') }}"
                                   autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" data-lpignore="true" data-1p-ignore>
                            @error('wolinet_ai_key')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div id="aiConnectionTestResult" class="mt-3 d-none"></div>
                    </div>

                    <div class="card-footer bg-whitesmoke d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-outline-info" id="testAiConnectionBtn">
                            <i class="fas fa-plug mr-1"></i>{{ __('Test Connection') }}
                        </button>
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-save mr-1"></i>{{ __('Save AI Configuration') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-layer-group mr-2 text-primary"></i>{{ __('Unified AI Capabilities') }}</h4>
                </div>
                <div class="card-body">
                    <p class="text-muted small">{{ __('All OUT SCLMS intelligent features share this unified Wolinet AI configuration:') }}</p>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-2"><i class="fas fa-comments text-success mr-2"></i><strong>{{ __('Student AI Tutor:') }}</strong> {{ __('Web & mobile study assistance with optional RAG knowledge retrieval.') }}</li>
                        <li class="mb-2"><i class="fas fa-graduation-cap text-primary mr-2"></i><strong>{{ __('Course Builder & AI Studio:') }}</strong> {{ __('Course descriptions, curriculum drafting, quizzes, rubrics, and FAQs.') }}</li>
                        <li class="mb-2"><i class="fas fa-image text-info mr-2"></i><strong>{{ __('Media & Document Tools:') }}</strong> {{ __('Cover image generation, syllabus OCR, and academic research search.') }}</li>
                        <li class="mb-0"><i class="fas fa-microphone text-warning mr-2"></i><strong>{{ __('Audio Transcription:') }}</strong> {{ __('Automatic transcription for recorded lectures.') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const testBtn = document.getElementById('testAiConnectionBtn');
        const syncBtn = document.getElementById('syncWolinetModelsBtn');
        const resultBox = document.getElementById('aiConnectionTestResult');

        if (testBtn && resultBox) {
            testBtn.addEventListener('click', function () {
                const baseUrl = document.getElementById('wolinetAiUrl')?.value || '';
                const apiKey = document.getElementById('wolinetAiKey')?.value || '';

                resultBox.className = 'alert alert-info mt-3';
                resultBox.textContent = 'Testing Wolinet AI connection...';

                fetch("{{ route('admin.settings.ai.test') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ base_url: baseUrl, api_key: apiKey })
                })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => {
                    resultBox.className = 'alert mt-3 ' + (ok && data.ok ? 'alert-success' : 'alert-warning');
                    const msg = data.probe?.message || 'Probe completed.';
                    const count = data.model_count ? ` (${data.model_count} models available)` : '';
                    resultBox.textContent = msg + count;
                })
                .catch(() => {
                    resultBox.className = 'alert alert-danger mt-3';
                    resultBox.textContent = 'Network error while probing AI service.';
                });
            });
        }

        if (syncBtn) {
            syncBtn.addEventListener('click', function () {
                const select = document.getElementById('wolinetAiModel');
                if (!select) return;

                syncBtn.disabled = true;
                fetch("{{ route('admin.settings.ai.models') }}", {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.ok && data.models) {
                        const current = select.value;
                        select.innerHTML = '';
                        Object.entries(data.models).forEach(([id, label]) => {
                            const opt = document.createElement('option');
                            opt.value = id;
                            opt.textContent = label;
                            if (id === current) opt.selected = true;
                            select.appendChild(opt);
                        });
                    }
                })
                .finally(() => { syncBtn.disabled = false; });
            });
        }
    })();
</script>
@endpush
