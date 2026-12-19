<div class="form-grid">
    <div class="form-group">
        <label for="input-type">Tipo de contenido *</label>
        <select id="input-type" name="type" required data-testid="input-type">
            <option value="story" @selected(old('type', $item->type) === 'story')>Relato / Mi historia</option>
            <option value="video" @selected(old('type', $item->type) === 'video')>Video (YouTube u otro)</option>
            <option value="channel" @selected(old('type', $item->type) === 'channel')>Canal recomendado</option>
        </select>
    </div>

    <div class="form-group">
        <label for="input-category">Categoría</label>
        <input
            id="input-category"
            name="category"
            type="text"
            maxlength="80"
            value="{{ old('category', $item->category) }}"
            placeholder="Ej. Mi historia, Cómo lo superé, Videos"
            data-testid="input-category"
        >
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
            placeholder="Un título cercano y claro..."
            data-testid="input-title"
        >
    </div>

    <div class="form-group full">
        <label for="input-summary">Resumen corto (máx. 280 caracteres)</label>
        <input
            id="input-summary"
            name="summary"
            type="text"
            maxlength="280"
            value="{{ old('summary', $item->summary) }}"
            placeholder="Breve adelanto que se verá en la tarjeta de la app móvil"
            data-testid="input-summary"
        >
    </div>

    <div class="form-group full">
        <label for="input-content">Historia / Relato completo (ideal para tipo Relato)</label>
        <textarea
            id="input-content"
            name="content"
            placeholder="Escribe aquí el relato completo..."
            data-testid="input-content"
        >{{ old('content', $item->content) }}</textarea>
    </div>

    <div class="form-group">
        <label for="input-url">Enlace (YouTube, canal o recurso)</label>
        <input
            id="input-url"
            name="url"
            type="url"
            maxlength="500"
            value="{{ old('url', $item->url) }}"
            placeholder="https://www.youtube.com/..."
            data-testid="input-url"
        >
    </div>

    <div class="form-group">
        <label for="input-thumbnail-url">URL de miniatura (opcional)</label>
        <input
            id="input-thumbnail-url"
            name="thumbnail_url"
            type="url"
            maxlength="500"
            value="{{ old('thumbnail_url', $item->thumbnail_url) }}"
            placeholder="https://..."
            data-testid="input-thumbnail-url"
        >
    </div>

    <div class="form-group">
        <label for="input-sort-order">Orden de aparición (menor aparece primero)</label>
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
                <span>Destacar arriba</span>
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
