<div class="form-grid">
    <div class="form-group">
        <label for="input-chapter-number">Número de capítulo *</label>
        <input
            id="input-chapter-number"
            name="chapter_number"
            type="number"
            min="1"
            max="65535"
            required
            value="{{ old('chapter_number', $chapter->chapter_number) }}"
            data-testid="input-chapter-number"
        >
    </div>

    <div class="form-group" style="justify-content:flex-end;">
        <label class="checkbox-row" style="cursor:pointer;">
            <input
                id="input-chapter-published"
                name="is_published"
                type="checkbox"
                value="1"
                @checked(old('is_published', $chapter->is_published ?? true))
                data-testid="input-chapter-published"
            >
            <span>Capítulo publicado en la app</span>
        </label>
    </div>

    <div class="form-group full">
        <label for="input-chapter-title">Título del capítulo *</label>
        <input
            id="input-chapter-title"
            name="title"
            type="text"
            maxlength="180"
            required
            value="{{ old('title', $chapter->title) }}"
            placeholder="Ej. Cómo comenzó todo"
            data-testid="input-chapter-title"
        >
    </div>

    <div class="form-group full">
        <label for="input-chapter-quote">Cita destacada (opcional, máx. 280 caracteres)</label>
        <input
            id="input-chapter-quote"
            name="highlight_quote"
            type="text"
            maxlength="280"
            value="{{ old('highlight_quote', $chapter->highlight_quote) }}"
            placeholder="Ej. «Leer un libro dos veces no cambiaría el final»."
            data-testid="input-chapter-quote"
        >
    </div>

    <div class="form-group full">
        <label for="input-chapter-content">Texto del capítulo *</label>
        <textarea
            id="input-chapter-content"
            name="content"
            required
            style="min-height: 280px;"
            placeholder="Escribe el texto completo del capítulo..."
            data-testid="input-chapter-content"
        >{{ old('content', $chapter->content) }}</textarea>
    </div>
</div>

<div style="display:flex; justify-content:flex-end; gap:12px; margin-top:24px;">
    <a href="{{ route('admin.story.index') }}" id="btn-cancel-chapter" data-testid="btn-cancel-chapter" class="btn btn-secondary">
        Cancelar
    </a>
    <button type="submit" id="btn-save-chapter" data-testid="btn-save-chapter" class="btn btn-primary">
        {{ $submitLabel }}
    </button>
</div>
