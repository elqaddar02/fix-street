<?php

namespace Tests\Feature;

use App\Models\City;
use Database\Seeders\CitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_install_opens_with_only_sale(): void
    {
        $this->seed(CitySeeder::class);

        $this->assertSame(['Salé'], City::where('active', true)->pluck('name')->all());
        $this->assertTrue(City::where('name', 'Salé')->first()->hasBoundary());
    }

    public function test_seeding_again_keeps_the_admins_choices(): void
    {
        $this->seed(CitySeeder::class);
        City::where('name', 'Rabat')->update(['active' => true]);
        City::where('name', 'Salé')->update(['active' => false]);

        $this->seed(CitySeeder::class);

        $this->assertSame(['Rabat'], City::where('active', true)->pluck('name')->all());
    }
}
