<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InquiryController extends Controller
{
    public function booking(Request $request): JsonResponse
    {
        $entry = $request->validate([
            'slug' => ['required', Rule::in(array_column(config('travel.items'), 0))],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'guests' => ['required', 'integer', 'between:1,30'],
        ]);

        return $this->store('booking', $entry, 'Your booking request has been saved.');
    }

    public function contact(Request $request): JsonResponse
    {
        $entry = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        return $this->store('contact', $entry, 'Your message has been saved.');
    }

    public function subscribe(Request $request): JsonResponse
    {
        $entry = $request->validate(['email' => ['required', 'email', 'max:254']]);
        DB::table('newsletter_subscriptions')->insertOrIgnore([
            'email' => Str::lower($entry['email']),
            'created_at' => now(),
        ]);

        return response()->json(['message' => 'You’re subscribed.']);
    }

    private function store(string $type, array $entry, string $message): JsonResponse
    {
        $reference = (string) Str::ulid();
        DB::table('travel_inquiries')->insert([
            'reference' => $reference,
            'type' => $type,
            'payload' => json_encode($entry, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);

        return response()->json(['message' => $message, 'reference' => $reference], 201);
    }
}
