<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_access_the_catalog_editor(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Admin sign in');

        $user = User::factory()->create();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->actingAs($user)->post('/admin/listings', [])->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Manage travel catalog');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_admin_changes_appear_in_the_public_catalog_and_keep_listing_urls(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->post('/admin/destinations', ['name' => 'Test Coast', 'description' => 'A beach destination.'])
            ->assertRedirect('/admin/destinations');
        $this->get('/admin/destinations')->assertOk()->assertSee('Test Coast');
        $this->get('/admin')->assertOk()->assertDontSee('Add destination');
        $destination = DB::table('destinations')->where('name', 'Test Coast')->value('id');

        Storage::fake('local');
        $listing = [
            'destination_id' => $destination,
            'name' => 'Coastal day trip',
            'type' => 'tour',
            'category' => 'bangladesh',
            'duration' => '1 day',
            'price' => 2900,
            'description' => 'A day by the sea.',
        ];
        $this->get('/admin/listings/create')->assertOk()->assertSee('name="photo"', false);
        $this->post('/admin/listings', $listing)->assertSessionHasErrors('photo');
        $this->post('/admin/listings', $listing + ['photo' => $this->photo()->size(5121)])->assertSessionHasErrors('photo');
        $this->post('/admin/listings', $listing + ['photo' => $this->photo()->size(5120)])
            ->assertRedirect('/admin')->assertSessionHasNoErrors();
        $record = DB::table('travel_listings')->where('name', $listing['name'])->first();
        Storage::disk('local')->assertExists($record->image);
        $this->getJson('/api/v1/catalog/'.$record->slug)->assertJsonPath('data.price', 2900)->assertJsonPath('data.image', $record->image);
        $this->get('/api/v1/'.$record->image)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->delete('/admin/destinations/'.$destination)->assertSessionHasErrors('destination');

        $this->put('/admin/destinations/'.$destination, ['name' => 'Renamed Coast'])->assertRedirect('/admin/destinations');
        $this->put('/admin/listings/'.$record->id, array_replace($listing, ['name' => 'Renamed trip']))->assertRedirect('/admin');
        $this->getJson('/api/v1/catalog/'.$record->slug)->assertJsonPath('data.name', 'Renamed trip')
            ->assertJsonPath('data.location', 'Renamed Coast');

        $this->assertDatabaseHas('travel_listings', ['id' => $record->id, 'image' => $record->image]);
        $this->put('/admin/listings/'.$record->id, $listing + ['photo' => $this->photo()])
            ->assertRedirect('/admin')->assertSessionHasNoErrors();
        $newImage = DB::table('travel_listings')->where('id', $record->id)->value('image');
        Storage::disk('local')->assertMissing($record->image);
        Storage::disk('local')->assertExists($newImage);

        $this->delete('/admin/listings/'.$record->id)->assertRedirect('/admin');
        Storage::disk('local')->assertMissing($newImage);
        $this->getJson('/api/v1/catalog/'.$record->slug)->assertNotFound();
        $this->delete('/admin/destinations/'.$destination)->assertRedirect('/admin/destinations');
        $this->assertDatabaseMissing('destinations', ['id' => $destination]);
    }

    private function photo(): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jG1sAAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent('listing.png', $png);
    }

    public function test_company_details_and_logo_are_visible_via_the_public_api(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jG1sAAAAASUVORK5CYII=');

        $this->actingAs($admin)->put('/admin/company', [
            'address' => "Street 1\nDhaka",
            'phones' => "+880 123 456\n+880 234 567",
            'email' => 'contact@example.com',
            'facebook_url' => 'https://www.facebook.com/airvisamate',
            'whatsapp_number' => '+880 1712-345678',
            'logo' => UploadedFile::fake()->createWithContent('logo.png', $png),
        ])->assertRedirect('/admin/company')->assertSessionHasNoErrors();

        $this->get('/admin/company')->assertOk()
            ->assertSee('Public contact information')
            ->assertSee('Company logo preview')
            ->assertSee('https://www.facebook.com/airvisamate')
            ->assertSee('+880 1712-345678')
            ->assertSee('aria-current="page"', false);

        $this->getJson('/api/v1/company')->assertOk()
            ->assertJsonPath('data.address', "Street 1\nDhaka")
            ->assertJsonPath('data.phones', ['+880 123 456', '+880 234 567'])
            ->assertJsonPath('data.logo', '/api/v1/company/logo')
            ->assertJsonPath('data.facebook_url', 'https://www.facebook.com/airvisamate')
            ->assertJsonPath('data.whatsapp_number', '+880 1712-345678')
            ->assertJsonPath('data.whatsapp_url', 'https://wa.me/8801712345678');
        $this->get('/api/v1/company/logo')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->put('/admin/company', [
            'facebook_url' => 'https://facebook.com.example.org/airvisamate',
            'whatsapp_number' => '01712345678',
        ])->assertSessionHasErrors(['facebook_url', 'whatsapp_number']);

        $this->put('/admin/company', ['remove_logo' => '1'])->assertRedirect('/admin/company');
        $this->get('/api/v1/company/logo')->assertNotFound();
        $this->getJson('/api/v1/company')
            ->assertJsonPath('data.facebook_url', null)
            ->assertJsonPath('data.whatsapp_url', null);
    }
}
