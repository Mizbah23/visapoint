<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['sometimes', Rule::in(['tour', 'hotel', 'service'])],
            'category' => ['sometimes', Rule::in(['bangladesh', 'international', 'umrah', 'travel'])],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $entries = $this->entries();
        foreach (['type', 'category'] as $field) {
            if (isset($filters[$field])) {
                $entries = $entries->where($field, $filters[$field]);
            }
        }

        if (filled($filters['q'] ?? null)) {
            $entries = $entries->filter(fn (array $entry): bool => Str::contains(
                str_replace('’', "'", implode(' ', [$entry['name'], $entry['location'], $entry['category'], $entry['description']])),
                str_replace('’', "'", trim($filters['q'])),
                ignoreCase: true,
            ));
        }

        return response()->json(['data' => $entries->values()]);
    }

    public function show(string $slug): JsonResponse
    {
        $entry = $this->entries()->firstWhere('slug', $slug);
        abort_if($entry === null, 404, 'This listing could not be found.');

        return response()->json(['data' => $entry]);
    }

    private function entries(): Collection
    {
        $fields = ['slug', 'type', 'category', 'name', 'location', 'duration', 'price', 'image', 'description'];

        return collect(config('travel.items'))->map(fn (array $entry): array => array_combine($fields, $entry));
    }
}
