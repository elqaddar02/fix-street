<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    use RefreshDatabase;

    public static function missingAddresses(): array
    {
        return ['unknown address' => ['/no-such-page'], 'deleted report' => ['/reports/99999']];
    }

    #[DataProvider('missingAddresses')]
    public function test_it_keeps_the_site_navigation_language_and_sign_in(string $url): void
    {
        $this->actingAs(User::factory()->create())->withSession(['locale' => 'fr'])->get($url)
            ->assertNotFound()
            ->assertSee('Page introuvable')
            ->assertSee(route('home'))
            ->assertSee(route('reports.index'))
            ->assertSee(route('dashboard'));
    }

    public function test_guests_see_it_too(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee(__('errors.not_found_title'))->assertSee(route('login'));
    }

    public function test_background_requests_still_get_json(): void
    {
        $this->getJson('/reports/99999')->assertNotFound()->assertJsonStructure(['message']);
    }
}
