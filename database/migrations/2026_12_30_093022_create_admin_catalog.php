<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_admin')->default(false);
        });

        Schema::create('destinations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
        });

        Schema::create('travel_listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('destination_id')->constrained()->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('type', 20);
            $table->string('category', 20);
            $table->string('name', 150);
            $table->string('duration', 100);
            $table->unsignedInteger('price')->nullable();
            $table->string('image', 500);
            $table->text('description');
        });

        Schema::create('company_settings', function (Blueprint $table): void {
            $table->id();
            $table->text('address')->nullable();
            $table->json('phones');
            $table->string('email')->nullable();
            $table->string('logo_mime', 40)->nullable();
            $table->mediumText('logo_data')->nullable();
        });

        DB::table('company_settings')->insert(['id' => 1, 'phones' => '[]']);
        $destinations = [];
        foreach ($this->existingListings() as [$slug, $type, $category, $name, $location, $duration, $price, $image, $description]) {
            $destinations[$location] ??= DB::table('destinations')->insertGetId(['name' => $location]);

            DB::table('travel_listings')->insert([
                'destination_id' => $destinations[$location],
                'slug' => $slug,
                'type' => $type,
                'category' => $category,
                'name' => $name,
                'duration' => $duration,
                'price' => $price,
                'image' => $image,
                'description' => $description,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
        Schema::dropIfExists('travel_listings');
        Schema::dropIfExists('destinations');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_admin');
        });
    }

    private function existingListings(): array
    {
        return [
            ['coastal-escape', 'tour', 'bangladesh', 'Cox’s Bazar Coastal Escape', 'Cox’s Bazar', '3 days · 2 nights', 9800, 'coast', 'Spend three days by the Bay of Bengal, with a Marine Drive outing and time to explore the coast at your own pace.'],
            ['sundarbans-safari', 'tour', 'bangladesh', 'Sundarbans River Safari', 'Sundarbans', '3 days · 2 nights', 12500, 'forest', 'Travel through mangrove waterways with a local guide and watch for wildlife along the riverbanks.'],
            ['sylhet-green-trails', 'tour', 'bangladesh', 'Sylhet Green Trails', 'Sylhet', '2 days · 1 night', 7500, 'hero', 'Visit tea gardens and explore forest trails in the northeast of Bangladesh.'],
            ['maldives-island-retreat', 'tour', 'international', 'Maldives Island Retreat', 'Maldives', '5 days · 4 nights', 160000, 'islands', 'Unwind on a tropical island with lagoon views, boat transfers, and time for snorkeling.'],
            ['guided-umrah', 'tour', 'umrah', 'Guided Umrah Journey', 'Makkah & Madinah', '14 days', 140000, 'umrah', 'Plan a guided pilgrimage with flights, ground transfers, and accommodation in both holy cities.'],
            ['coastal-resort', 'hotel', 'bangladesh', 'Bayfront Resort', 'Cox’s Bazar', 'Per night', 4500, 'resort', 'A seaside stay with a pool and easy access to the beach. Request your dates to check room options.'],
            ['island-lodge', 'hotel', 'international', 'Lagoon Island Lodge', 'Maldives', 'Per night', 18500, 'islands', 'A quiet island stay with direct lagoon access and optional boat transfers.'],
            ['garden-retreat', 'hotel', 'bangladesh', 'Green Hills Retreat', 'Sylhet', 'Per night', 5200, 'hero', 'A countryside retreat near Sylhet with garden views and space to unwind.'],
            ['visa-assistance', 'service', 'travel', 'Visa assistance', 'Travel services', 'Consultation', null, 'hero', 'Get help organizing documents and preparing for your visa application.'],
            ['flight-ticketing', 'service', 'travel', 'Flight ticketing', 'Travel services', 'Consultation', null, 'islands', 'Get help comparing domestic and international routes for your journey.'],
            ['pilgrimage-planning', 'service', 'travel', 'Hajj & Umrah planning', 'Travel services', 'Consultation', null, 'umrah', 'Discuss your preferred travel dates, accommodation, and group arrangements.'],
            ['hotel-reservations', 'service', 'travel', 'Hotel reservations', 'Travel services', 'Consultation', null, 'resort', 'Find a stay that fits your itinerary, from a city hotel to a coastal resort.'],
        ];
    }
};
