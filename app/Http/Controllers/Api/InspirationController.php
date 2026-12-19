<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InspirationItemResource;
use App\Models\InspirationItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InspirationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $type = $request->query('type');

        $query = InspirationItem::query()
            ->with('author:id,name')
            ->published()
            ->ordered();

        if (is_string($type) && in_array($type, InspirationItem::TYPES, true)) {
            $query->where('type', $type);
        }

        $items = $query->get();

        return response()->json([
            'data' => InspirationItemResource::collection($items),
        ]);
    }

    public function show(InspirationItem $inspirationItem): JsonResponse
    {
        if (! $inspirationItem->is_published) {
            return response()->json([
                'message' => 'Contenido no encontrado.',
            ], 404);
        }

        $inspirationItem->load('author:id,name');

        return response()->json(new InspirationItemResource($inspirationItem));
    }
}
