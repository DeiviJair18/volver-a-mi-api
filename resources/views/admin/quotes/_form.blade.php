@php
    $currentType = old('type', $quote->type ?: 'quote');
    $isMediaType = $currentType === 'media';
@endphp

<div class="form-grid">
    <div class="form-group">
        <label for="input-quote-type">Tipo *</label>
        <select id="input-quote-type" name="type" required data-testid="input-quote-type">
            <option value="quote" @selected($currentType === 'quote')>Frase del día (prioridad en Inicio)</option>
            <option value="lesson" @selected($currentType === 'lesson')>Lección del creador (visible solo ese día)</option>
            <option value="media" @selected($currentType === 'media')>Video / Post del día (TikTok, Instagram, YouTube)</option>
        </select>
    </div>

    <div class="form-group">
        <label for="input-quote-date">Fecha visible en la app *</label>
        <input
            id="input-quote-date"
            name="publish_date"
            type="date"
            required
            value="{{ old('publish_date', $quote->publish_date?->format('Y-m-d') ?? now()->toDateString()) }}"
            data-testid="input-quote-date"
            style="width:100%; padding:11px 14px; border-radius:14px; border:1.2px solid var(--border); background:var(--white); color:var(--ink); font-family:inherit; font-size:0.94rem;"
        >
        <span style="font-size:0.78rem; color:var(--muted);">
            Visible todo este día; al día siguiente desaparece automáticamente de Inicio.
        </span>
    </div>

    <div id="media-fields-wrap" class="form-group full" style="{{ $isMediaType ? '' : 'display:none;' }}">
        <div class="form-grid">
            <div class="form-group full">
                <label for="input-quote-url">Enlace del video o publicación (TikTok, Instagram, YouTube) *</label>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <input
                        id="input-quote-url"
                        name="url"
                        type="url"
                        maxlength="2000"
                        value="{{ old('url', $quote->url) }}"
                        placeholder="https://www.tiktok.com/@.../video/... · https://www.instagram.com/reel/... · https://youtu.be/..."
                        data-testid="input-quote-url"
                        style="flex:1; min-width:240px;"
                    >
                    <button
                        type="button"
                        id="btn-fetch-quote-metadata"
                        data-testid="btn-fetch-quote-metadata"
                        class="btn btn-lime"
                    >
                        Obtener datos
                    </button>
                </div>
                <div id="quote-metadata-feedback" data-testid="quote-metadata-feedback" style="font-size:0.82rem; color:var(--muted); min-height:18px;"></div>
            </div>

            <div class="form-group full">
                <label for="input-quote-thumbnail">Miniatura (autocompletada, opcional)</label>
                <input
                    id="input-quote-thumbnail"
                    name="thumbnail_url"
                    type="url"
                    maxlength="4000"
                    value="{{ old('thumbnail_url', $quote->thumbnail_url) }}"
                    placeholder="https://..."
                    data-testid="input-quote-thumbnail"
                >
                <div id="quote-thumbnail-preview-wrap" style="margin-top:10px; {{ old('thumbnail_url', $quote->thumbnail_url) ? '' : 'display:none;' }}">
                    <img
                        id="quote-thumbnail-preview"
                        data-testid="quote-thumbnail-preview"
                        src="{{ old('thumbnail_url', $quote->thumbnail_url) }}"
                        alt="Vista previa de miniatura"
                        style="max-width:240px; max-height:140px; border-radius:16px; border:1px solid var(--border); object-fit:cover;"
                    >
                </div>
            </div>
        </div>
    </div>

    <div class="form-group full">
        <label id="label-quote-title" for="input-quote-title">
            {{ $isMediaType ? 'Título del video o publicación *' : 'Título (opcional, ideal para Lecciones)' }}
        </label>
        <input
            id="input-quote-title"
            name="title"
            type="text"
            maxlength="160"
            value="{{ old('title', $quote->title) }}"
            placeholder="{{ $isMediaType ? 'Se autocompleta al pulsar «Obtener datos» o escríbelo tú' : 'Ej. Aprender a soltar sin rencor' }}"
            data-testid="input-quote-title"
        >
    </div>

    <div class="form-group full">
        <label id="label-quote-content" for="input-quote-content">
            {{ $isMediaType ? 'Nota del creador (opcional)' : 'Contenido *' }}
        </label>
        <textarea
            id="input-quote-content"
            name="content"
            @if (! $isMediaType) required @endif
            placeholder="{{ $isMediaType ? 'Ej. Me salió este video hoy en la mañana y quería compartírselos...' : 'Escribe aquí la frase del día o la lección completa...' }}"
            data-testid="input-quote-content"
        >{{ old('content', $quote->content) }}</textarea>
    </div>

    <div class="form-group full">
        <label class="checkbox-row" style="cursor:pointer;">
            <input
                id="input-quote-active"
                name="is_active"
                type="checkbox"
                value="1"
                @checked(old('is_active', $quote->is_active ?? true))
                data-testid="input-quote-active"
            >
            <span>Registro activo (visible en la app en la fecha indicada)</span>
        </label>
    </div>
</div>

<div style="display:flex; justify-content:flex-end; gap:12px; margin-top:24px;">
    <a href="{{ route('admin.quotes.index') }}" id="btn-cancel-quote" data-testid="btn-cancel-quote" class="btn btn-secondary">
        Cancelar
    </a>
    <button type="submit" id="btn-save-quote" data-testid="btn-save-quote" class="btn btn-primary">
        {{ $submitLabel }}
    </button>
</div>

<script>
    (function () {
        const typeSelect = document.getElementById('input-quote-type');
        const mediaWrap = document.getElementById('media-fields-wrap');
        const urlInput = document.getElementById('input-quote-url');
        const titleInput = document.getElementById('input-quote-title');
        const titleLabel = document.getElementById('label-quote-title');
        const contentInput = document.getElementById('input-quote-content');
        const contentLabel = document.getElementById('label-quote-content');
        const thumbInput = document.getElementById('input-quote-thumbnail');
        const thumbWrap = document.getElementById('quote-thumbnail-preview-wrap');
        const thumbImg = document.getElementById('quote-thumbnail-preview');
        const fetchBtn = document.getElementById('btn-fetch-quote-metadata');
        const feedback = document.getElementById('quote-metadata-feedback');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function syncMediaVisibility() {
            const isMedia = typeSelect?.value === 'media';
            if (mediaWrap) mediaWrap.style.display = isMedia ? '' : 'none';
            if (urlInput) urlInput.required = isMedia;
            if (titleInput) {
                titleInput.required = isMedia;
                titleInput.placeholder = isMedia
                    ? 'Se autocompleta al pulsar «Obtener datos» o escríbelo tú'
                    : 'Ej. Aprender a soltar sin rencor';
            }
            if (titleLabel) {
                titleLabel.textContent = isMedia
                    ? 'Título del video o publicación *'
                    : 'Título (opcional, ideal para Lecciones)';
            }
            if (contentInput) {
                contentInput.required = !isMedia;
                contentInput.placeholder = isMedia
                    ? 'Ej. Me salió este video hoy en la mañana y quería compartírselos...'
                    : 'Escribe aquí la frase del día o la lección completa...';
            }
            if (contentLabel) {
                contentLabel.textContent = isMedia
                    ? 'Nota del creador (opcional)'
                    : 'Contenido *';
            }
        }

        function updatePreview(url) {
            if (url && url.trim() !== '') {
                thumbImg.src = url.trim();
                thumbWrap.style.display = 'block';
            } else {
                thumbWrap.style.display = 'none';
            }
        }

        typeSelect?.addEventListener('change', syncMediaVisibility);
        thumbInput?.addEventListener('input', () => updatePreview(thumbInput.value));
        syncMediaVisibility();

        fetchBtn?.addEventListener('click', async () => {
            const url = (urlInput?.value || '').trim();
            if (!url) {
                feedback.style.color = '#BA1A1A';
                feedback.textContent = 'Pega una URL válida de TikTok, Instagram o YouTube.';
                return;
            }

            fetchBtn.disabled = true;
            fetchBtn.textContent = 'Obteniendo...';
            feedback.style.color = '#484458';
            feedback.textContent = 'Consultando metadatos del enlace...';

            try {
                const response = await fetch('{{ route('admin.inspiration.fetch-metadata') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ url }),
                });
                const data = await response.json();

                if (!response.ok) {
                    feedback.style.color = '#BA1A1A';
                    feedback.textContent = data.message || 'No se pudieron obtener datos; puedes escribir el título manualmente.';
                    return;
                }

                if (data.title) titleInput.value = data.title;
                if (data.thumbnail_url) {
                    thumbInput.value = data.thumbnail_url;
                    updatePreview(data.thumbnail_url);
                }

                feedback.style.color = '#191E00';
                feedback.textContent = 'Datos obtenidos correctamente. Revisa y publica para hoy.';
            } catch (err) {
                feedback.style.color = '#BA1A1A';
                feedback.textContent = 'Error de red al consultar metadatos.';
            } finally {
                fetchBtn.disabled = false;
                fetchBtn.textContent = 'Obtener datos';
            }
        });
    })();
</script>
