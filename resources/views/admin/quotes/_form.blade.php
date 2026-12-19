<div class="form-grid">
    <div class="form-group">
        <label for="input-quote-type">Tipo *</label>
        <select id="input-quote-type" name="type" required data-testid="input-quote-type">
            <option value="quote" @selected(old('type', $quote->type) === 'quote')>Frase del día (prioridad en Inicio)</option>
            <option value="lesson" @selected(old('type', $quote->type) === 'lesson')>Lección (API /api/lessons)</option>
        </select>
    </div>

    <div class="form-group">
        <label for="input-quote-date">Fecha de publicación (YYYY-MM-DD, opcional)</label>
        <input
            id="input-quote-date"
            name="publish_date"
            type="date"
            value="{{ old('publish_date', $quote->publish_date?->format('Y-m-d')) }}"
            data-testid="input-quote-date"
            style="width:100%; padding:11px 14px; border-radius:14px; border:1.2px solid var(--border); background:var(--white); color:var(--ink); font-family:inherit; font-size:0.94rem;"
        >
    </div>

    <div class="form-group full">
        <label for="input-quote-title">Título (opcional, ideal para Lecciones)</label>
        <input
            id="input-quote-title"
            name="title"
            type="text"
            maxlength="160"
            value="{{ old('title', $quote->title) }}"
            placeholder="Ej. Aprender a soltar sin rencor"
            data-testid="input-quote-title"
        >
    </div>

    <div class="form-group full">
        <label for="input-quote-content">Contenido *</label>
        <textarea
            id="input-quote-content"
            name="content"
            required
            placeholder="Escribe aquí la frase del día o la lección completa..."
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
            <span>Registro activo (visible en la app)</span>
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
