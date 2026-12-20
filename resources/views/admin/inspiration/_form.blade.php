<div class="form-grid">
    <div class="form-group full">
        <label for="input-url">Enlace (YouTube, TikTok, Instagram, Spotify u otra red) *</label>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <input
                id="input-url"
                name="url"
                type="url"
                maxlength="2000"
                required
                value="{{ old('url', $item->url) }}"
                placeholder="https://www.tiktok.com/@... · https://www.youtube.com/... · https://www.instagram.com/..."
                data-testid="input-url"
                style="flex:1; min-width:240px;"
            >
            <button
                type="button"
                id="btn-fetch-metadata"
                data-testid="btn-fetch-metadata"
                class="btn btn-lime"
            >
                Obtener datos
            </button>
        </div>
        <div id="metadata-feedback" data-testid="metadata-feedback" style="font-size:0.82rem; color:var(--muted); min-height:18px;"></div>
    </div>

    <div class="form-group full">
        <label for="input-title">Título *</label>
        <input
            id="input-title"
            name="title"
            type="text"
            maxlength="160"
            required
            value="{{ old('title', $item->title) }}"
            placeholder="Se autocompleta al pulsar «Obtener datos» o escríbelo manualmente"
            data-testid="input-title"
        >
    </div>

    <div class="form-group">
        <label for="input-type">Tipo *</label>
        <select id="input-type" name="type" required data-testid="input-type">
            <option value="video" @selected(old('type', $item->type) === 'video')>Video / TikTok / Reel</option>
            <option value="channel" @selected(old('type', $item->type) === 'channel')>Canal / Perfil / Cuenta</option>
        </select>
    </div>

    <div class="form-group">
        <label for="input-category">Red / Categoría</label>
        <input
            id="input-category"
            name="category"
            type="text"
            maxlength="80"
            value="{{ old('category', $item->category) }}"
            placeholder="Ej. TikTok, YouTube, Instagram, Spotify"
            data-testid="input-category"
        >
    </div>

    <div class="form-group full">
        <label for="input-thumbnail-url">Miniatura (autocompletada)</label>
        <input
            id="input-thumbnail-url"
            name="thumbnail_url"
            type="url"
            maxlength="4000"
            value="{{ old('thumbnail_url', $item->thumbnail_url) }}"
            placeholder="https://i.ytimg.com/..."
            data-testid="input-thumbnail-url"
        >
        <div id="thumbnail-preview-wrap" style="margin-top:10px; {{ old('thumbnail_url', $item->thumbnail_url) ? '' : 'display:none;' }}">
            <img
                id="thumbnail-preview"
                data-testid="thumbnail-preview"
                src="{{ old('thumbnail_url', $item->thumbnail_url) }}"
                alt="Vista previa de miniatura"
                style="max-width:260px; max-height:150px; border-radius:16px; border:1px solid var(--border); object-fit:cover;"
            >
        </div>
    </div>

    <div class="form-group">
        <label for="input-sort-order">Orden de aparición</label>
        <input
            id="input-sort-order"
            name="sort_order"
            type="number"
            min="0"
            max="100000"
            value="{{ old('sort_order', $item->sort_order ?? 0) }}"
            data-testid="input-sort-order"
        >
    </div>

    <div class="form-group" style="justify-content:flex-end;">
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <label class="checkbox-row" style="flex:1; cursor:pointer;">
                <input
                    id="input-is-featured"
                    name="is_featured"
                    type="checkbox"
                    value="1"
                    @checked(old('is_featured', $item->is_featured))
                    data-testid="input-is-featured"
                >
                <span>Destacado</span>
            </label>
            <label class="checkbox-row" style="flex:1; cursor:pointer;">
                <input
                    id="input-is-published"
                    name="is_published"
                    type="checkbox"
                    value="1"
                    @checked(old('is_published', $item->is_published ?? true))
                    data-testid="input-is-published"
                >
                <span>Publicado</span>
            </label>
        </div>
    </div>
</div>

<div style="display:flex; justify-content:flex-end; gap:12px; margin-top:24px;">
    <a href="{{ route('admin.inspiration.index') }}" id="btn-cancel-inspiration" data-testid="btn-cancel-inspiration" class="btn btn-secondary">
        Cancelar
    </a>
    <button type="submit" id="btn-save-inspiration" data-testid="btn-save-inspiration" class="btn btn-primary">
        {{ $submitLabel }}
    </button>
</div>

<script>
    (function () {
        const fetchBtn = document.getElementById('btn-fetch-metadata');
        const urlInput = document.getElementById('input-url');
        const titleInput = document.getElementById('input-title');
        const typeSelect = document.getElementById('input-type');
        const categoryInput = document.getElementById('input-category');
        const thumbInput = document.getElementById('input-thumbnail-url');
        const thumbWrap = document.getElementById('thumbnail-preview-wrap');
        const thumbImg = document.getElementById('thumbnail-preview');
        const feedback = document.getElementById('metadata-feedback');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function updatePreview(url) {
            if (url && url.trim() !== '') {
                thumbImg.src = url.trim();
                thumbWrap.style.display = 'block';
            } else {
                thumbWrap.style.display = 'none';
            }
        }

        thumbInput?.addEventListener('input', () => updatePreview(thumbInput.value));

        fetchBtn?.addEventListener('click', async () => {
            const url = (urlInput?.value || '').trim();
            if (!url) {
                feedback.style.color = '#BA1A1A';
                feedback.textContent = 'Pega una URL válida antes de obtener datos.';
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
                    if (data.type && (data.type === 'video' || data.type === 'channel')) {
                        typeSelect.value = data.type;
                    }
                    if (data.platform && !categoryInput.value) {
                        categoryInput.value = data.platform;
                    }
                    feedback.style.color = '#BA1A1A';
                    feedback.textContent = data.message || 'No se pudieron obtener datos de esta URL.';
                    return;
                }

                if (data.title) titleInput.value = data.title;
                if (data.type && (data.type === 'video' || data.type === 'channel')) {
                    typeSelect.value = data.type;
                }
                if (!categoryInput.value) {
                    categoryInput.value = data.platform || data.author_name || '';
                }
                if (data.thumbnail_url) {
                    thumbInput.value = data.thumbnail_url;
                    updatePreview(data.thumbnail_url);
                }

                feedback.style.color = '#191E00';
                feedback.textContent = 'Datos obtenidos correctamente. Revisa y guarda.';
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
