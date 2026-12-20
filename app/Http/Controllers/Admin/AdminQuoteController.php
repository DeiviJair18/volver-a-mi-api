<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminQuoteRequest;
use App\Models\AdminQuote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminQuoteController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type', '');
        $status = $request->query('status', '');

        $query = AdminQuote::query()
            ->with('author:id,name')
            ->orderByDesc('publish_date')
            ->orderByDesc('created_at');

        if (in_array($type, AdminQuote::TYPES, true)) {
            $query->where('type', $type);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $items = $query->get();

        $today = now()->toDateString();

        $stats = [
            'total' => AdminQuote::count(),
            'quotes' => AdminQuote::quotes()->active()->forDate($today)->count(),
            'lessons' => AdminQuote::lessons()->active()->forDate($today)->count(),
            'media' => AdminQuote::media()->active()->forDate($today)->count(),
        ];

        return view('admin.quotes.index', [
            'items' => $items,
            'stats' => $stats,
            'today' => $today,
            'selectedType' => $type,
            'selectedStatus' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $requestedType = (string) $request->query('type', 'quote');
        $defaultType = in_array($requestedType, AdminQuote::TYPES, true)
            ? $requestedType
            : 'quote';

        return view('admin.quotes.create', [
            'quote' => new AdminQuote([
                'type' => $defaultType,
                'publish_date' => now()->toDateString(),
                'is_active' => true,
            ]),
        ]);
    }

    public function store(StoreAdminQuoteRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isMedia = $validated['type'] === 'media';

        AdminQuote::create([
            'author_id' => $request->user()->id,
            'type' => $validated['type'],
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'] ?? '',
            'url' => $isMedia ? ($validated['url'] ?? null) : null,
            'thumbnail_url' => $isMedia ? ($validated['thumbnail_url'] ?? null) : null,
            'publish_date' => ($validated['publish_date'] ?? null) ?: now()->toDateString(),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.quotes.index')
            ->with('status', 'Contenido del día guardado correctamente.');
    }

    public function edit(AdminQuote $adminQuote): View
    {
        return view('admin.quotes.edit', [
            'quote' => $adminQuote,
        ]);
    }

    public function update(StoreAdminQuoteRequest $request, AdminQuote $adminQuote): RedirectResponse
    {
        $validated = $request->validated();
        $isMedia = $validated['type'] === 'media';

        $adminQuote->update([
            'type' => $validated['type'],
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'] ?? '',
            'url' => $isMedia ? ($validated['url'] ?? null) : null,
            'thumbnail_url' => $isMedia ? ($validated['thumbnail_url'] ?? null) : null,
            'publish_date' => ($validated['publish_date'] ?? null) ?: now()->toDateString(),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.quotes.index')
            ->with('status', 'Registro actualizado correctamente.');
    }

    public function toggleActive(AdminQuote $adminQuote): RedirectResponse
    {
        $adminQuote->update([
            'is_active' => ! $adminQuote->is_active,
        ]);

        $label = $adminQuote->is_active ? 'activado' : 'desactivado';

        return redirect()
            ->route('admin.quotes.index')
            ->with('status', "El registro fue {$label}.");
    }

    public function destroy(AdminQuote $adminQuote): RedirectResponse
    {
        $adminQuote->delete();

        return redirect()
            ->route('admin.quotes.index')
            ->with('status', 'Registro eliminado correctamente.');
    }
}
