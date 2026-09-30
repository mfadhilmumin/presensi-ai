<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

class CollectionResource extends ResourceCollection
{
    public function toArray(Request $request): array
    {
        if ($this->resource instanceof LengthAwarePaginator) {
            return $this->paginatedResponse($this->resource, $request);
        }

        return [
            'data' => $this->collection->map(function ($item) use ($request) {
                return $item instanceof ApiResource ? $item->toArray($request) : $item;
            })->all(),
            'meta' => [
                'count' => $this->collection->count(),
            ],
        ];
    }

    protected function paginatedResponse(LengthAwarePaginator $paginator, Request $request): array
    {
        return [
            'data' => $paginator->getCollection()->map(function ($item) use ($request) {
                return $item instanceof ApiResource ? $item->toArray($request) : $item;
            })->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ];
    }

    public function with(Request $request): array
    {
        return [];
    }
}