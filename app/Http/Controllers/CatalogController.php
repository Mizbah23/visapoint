<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['sometimes', Rule::in(['tour', 'hotel', 'service'])],
            'category' => ['sometimes', Rule::in(['bangladesh', 'international', 'umrah', 'travel'])],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $query = $this->listings();

        foreach (['type', 'category'] as $field) {
            if (isset($filters[$field])) {
                $query->where("travel_listings.$field", $filters[$field]);
            }
        }

        $entries = $query->orderBy('travel_listings.id')->get();
        if (filled($filters['q'] ?? null)) {
            $entries = $entries->filter(fn (object $entry): bool => Str::contains(
                str_replace('’', "'", implode(' ', [$entry->name, $entry->location, $entry->category, $entry->description])),
                str_replace('’', "'", trim($filters['q'])),
                ignoreCase: true,
            ));
        }

        return response()->json(['data' => $entries->values()]);
    }

    public function show(string $slug): JsonResponse
    {
        $entry = $this->listings()->where('slug', $slug)->first();
        abort_if($entry === null, 404, 'This listing could not be found.');

        return response()->json(['data' => $entry]);
    }

    public function listingPhoto(string $filename): StreamedResponse
    {
        $path = 'listing-photos/'.$filename;
        abort_unless(DB::table('travel_listings')->where('image', $path)->exists(), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, headers: [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function destinations(): JsonResponse
    {
        $destinations = DB::table('destinations')->select('id', 'name', 'description')
            ->where(function (Builder $query): void {
                $assigned = DB::table('travel_listings')->whereColumn('destination_id', 'destinations.id');
                $query->whereNotExists(clone $assigned)->orWhereExists($assigned->where('type', '!=', 'service'));
            })->orderBy('name')->get();

        return response()->json(['data' => $destinations]);
    }

    public function company(): JsonResponse
    {
        $company = DB::table('company_settings')->select('address', 'phones', 'email', 'logo_mime', 'facebook_url', 'whatsapp_number')->find(1);

        return response()->json(['data' => [
            'address' => $company->address,
            'phones' => json_decode($company->phones, true, flags: JSON_THROW_ON_ERROR),
            'email' => $company->email,
            'facebook_url' => $company->facebook_url,
            'whatsapp_number' => $company->whatsapp_number,
            'whatsapp_url' => $company->whatsapp_number
                ? 'https://wa.me/'.preg_replace('/\D/', '', $company->whatsapp_number)
                : null,
            'logo' => $company->logo_mime ? route('company.logo', absolute: false) : null,
        ]]);
    }

    public function logo(): Response
    {
        $company = DB::table('company_settings')->select('logo_data', 'logo_mime')->find(1);
        abort_unless($company->logo_data && $company->logo_mime, 404);

        return response(base64_decode($company->logo_data), 200, [
            'Content-Type' => $company->logo_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-cache',
        ]);
    }

    private function listings(): Builder
    {
        return DB::table('travel_listings')->join('destinations', 'destinations.id', '=', 'travel_listings.destination_id')
            ->select('slug', 'type', 'category', 'travel_listings.name', 'destinations.name as location', 'duration', 'price', 'image', 'travel_listings.description');
    }
}
