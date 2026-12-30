<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AdminController extends Controller
{
    public function loginForm(Request $request): View|RedirectResponse
    {
        if ($request->user()?->is_admin) {
            return to_route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (! Auth::attempt($credentials + ['is_admin' => true])) {
            throw ValidationException::withMessages(['email' => 'These credentials could not sign you in.']);
        }

        $request->session()->regenerate();

        return to_route('admin.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'listings' => DB::table('travel_listings')->join('destinations', 'destinations.id', '=', 'travel_listings.destination_id')
                ->select('travel_listings.*', 'destinations.name as destination')->orderBy('travel_listings.name')->simplePaginate(20),
        ]);
    }

    public function listingForm(?int $listing = null): View
    {
        return view('admin.listing', [
            'listing' => $listing === null ? null : DB::table('travel_listings')->find($listing) ?? abort(404),
            'destinations' => DB::table('destinations')->orderBy('name')->get(),
            'types' => ['tour' => 'Tour package', 'hotel' => 'Hotel', 'service' => 'Travel service'],
            'categories' => ['bangladesh' => 'Bangladesh', 'international' => 'International', 'umrah' => 'Hajj & Umrah', 'travel' => 'Travel services'],
        ]);
    }

    public function saveListing(Request $request, ?int $listing = null): RedirectResponse
    {
        $fields = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'destination_id' => ['required', 'integer', 'exists:destinations,id'],
            'type' => ['required', Rule::in(['tour', 'hotel', 'service'])],
            'category' => ['required', Rule::in(['bangladesh', 'international', 'umrah', 'travel'])],
            'duration' => ['required', 'string', 'max:100'],
            'price' => ['nullable', 'integer', 'between:0,4294967295'],
            'photo' => [$listing === null ? 'required' : 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'description' => ['required', 'string', 'max:10000'],
        ]);

        unset($fields['photo']);
        $photo = null;

        if ($request->hasFile('photo')) {
            $photo = $request->file('photo')->store('listing-photos', 'local');
            if ($photo === false) {
                throw ValidationException::withMessages(['photo' => 'The photo could not be saved. Please try again.']);
            }

            $fields['image'] = $photo;
        }

        try {
            $oldPhoto = DB::transaction(function () use ($listing, $fields): ?string {
                if ($listing === null) {
                    $slug = Str::limit(Str::slug($fields['name']), 120, '') ?: 'listing';
                    DB::table('travel_listings')->insert($fields + ['slug' => $slug.'-'.strtolower((string) Str::ulid())]);

                    return null;
                }

                $current = DB::table('travel_listings')->lockForUpdate()->find($listing) ?? abort(404);
                DB::table('travel_listings')->where('id', $listing)->update($fields);

                return $current->image;
            });
        } catch (Throwable $error) {
            $this->deleteUploadedPhoto($photo);
            throw $error;
        }

        if ($photo !== null) {
            $this->deleteUploadedPhoto($oldPhoto);
        }

        return to_route('admin.dashboard')->with('status', 'Listing saved.');
    }

    public function deleteListing(int $listing): RedirectResponse
    {
        $photo = DB::transaction(function () use ($listing): string {
            $current = DB::table('travel_listings')->lockForUpdate()->find($listing) ?? abort(404);
            DB::table('travel_listings')->delete($listing);

            return $current->image;
        });
        $this->deleteUploadedPhoto($photo);

        return to_route('admin.dashboard')->with('status', 'Listing deleted.');
    }

    public function destinations(): View
    {
        return view('admin.destinations', [
            'destinations' => DB::table('destinations')->orderBy('name')->get(),
        ]);
    }

    public function destinationForm(?int $destination = null): View
    {
        return view('admin.destination', [
            'destination' => $destination === null ? null : DB::table('destinations')->find($destination) ?? abort(404),
        ]);
    }

    public function saveDestination(Request $request, ?int $destination = null): RedirectResponse
    {
        $fields = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('destinations')->ignore($destination)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($destination === null) {
            DB::table('destinations')->insert($fields);
        } else {
            abort_unless(DB::table('destinations')->where('id', $destination)->exists(), 404);
            DB::table('destinations')->where('id', $destination)->update($fields);
        }

        return to_route('admin.destinations.index')->with('status', 'Destination saved.');
    }

    public function deleteDestination(int $destination): RedirectResponse
    {
        DB::transaction(function () use ($destination): void {
            abort_unless(DB::table('destinations')->lockForUpdate()->find($destination), 404);

            if (DB::table('travel_listings')->where('destination_id', $destination)->exists()) {
                throw ValidationException::withMessages(['destination' => 'Move or delete this destination’s listings before deleting it.']);
            }

            DB::table('destinations')->delete($destination);
        });

        return to_route('admin.destinations.index')->with('status', 'Destination deleted.');
    }

    public function companyForm(): View
    {
        return view('admin.company', ['company' => DB::table('company_settings')->select('address', 'phones', 'email', 'logo_mime', 'facebook_url', 'whatsapp_number')->find(1)]);
    }

    public function saveCompany(Request $request): RedirectResponse
    {
        $fields = $request->validate([
            'address' => ['nullable', 'string', 'max:1000'],
            'email' => ['nullable', 'email', 'max:254'],
            'facebook_url' => ['nullable', 'url:https', 'max:500', 'regex:~^https://(?:(?:www|m|web)\.)?(?:facebook\.com|fb\.com|fb\.me)/\S+$~iD'],
            'whatsapp_number' => ['nullable', 'string', 'max:40', 'regex:/^\+?[1-9](?:[ ().-]*[0-9]){6,14}$/D'],
            'phones' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:max_width=2400,max_height=2400'],
            'remove_logo' => ['sometimes', 'boolean'],
        ]);
        $phones = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', $fields['phones'] ?? '')))));
        foreach ($phones as $phone) {
            if (! preg_match('/^\+?[0-9(). -]{3,32}$/D', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 3) {
                throw ValidationException::withMessages(['phones' => 'Enter one valid phone number per line.']);
            }
        }

        $company = [
            'address' => $fields['address'] ?? null,
            'email' => $fields['email'] ?? null,
            'phones' => json_encode($phones, JSON_THROW_ON_ERROR),
            'facebook_url' => $fields['facebook_url'] ?? null,
            'whatsapp_number' => $fields['whatsapp_number'] ?? null,
        ];
        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            $company['logo_data'] = base64_encode($logo->get());
            $company['logo_mime'] = $logo->getMimeType();
        } elseif ($request->boolean('remove_logo')) {
            $company += ['logo_data' => null, 'logo_mime' => null];
        }

        DB::table('company_settings')->where('id', 1)->update($company);

        return to_route('admin.company')->with('status', 'Company details saved.');
    }

    private function deleteUploadedPhoto(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'listing-photos/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
