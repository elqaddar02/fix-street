<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinkPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_shared_report_shows_its_title_place_and_a_picture(): void
    {
        $report = Report::create([
            'title' => 'Trou "profond" <b>', 'description' => 'x', 'status' => 'OPEN',
            'user_id' => User::factory()->create()->id,
            'category_id' => Category::create(['name' => 'Pothole', 'name_ar' => 'حفرة'])->id,
            'city_id' => City::create(['name' => 'Salé', 'active' => true])->id,
        ]);
        $url = route('reports.show', $report);

        $page = $this->get($url)->assertOk()
            ->assertSee('<meta property="og:title" content="Trou &quot;profond&quot; &lt;b&gt;">', false)
            ->assertSee('<meta property="og:url" content="' . $url . '">', false)
            ->assertSee('og:image" content="' . asset('assets/share-card.png') . '"', false);
        $this->assertMatchesRegularExpression('/og:description" content="[^"]*Salé/u', $page->getContent());

        // With a photo on disk, the photo is the picture.
        $file = 'reports/link-preview-test.jpg';
        $path = storage_path('app/public/' . $file);
        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, 'x');
        try {
            $report->update(['image' => $file]);
            $this->get($url)->assertSee('og:image" content="' . asset('storage/' . $file) . '"', false);
        } finally {
            unlink($path);
        }
    }

    public function test_other_pages_use_the_logo_card_and_the_page_language(): void
    {
        $this->withSession(['locale' => 'fr'])->get(route('reports.index'))
            ->assertSee('og:title" content="' . __('nav.all_reports', [], 'fr') . '"', false)
            ->assertSee('Signalez les problèmes de rue', false)
            ->assertSee(asset('assets/share-card.png'), false);

        $this->assertFileExists(public_path('assets/share-card.png'));
    }
}
