<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TabNamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_citizen_page_has_its_own_tab_name(): void
    {
        $user = User::factory()->create();
        $report = Report::create([
            'title' => 'Trou <rue> & trottoir', 'description' => 'x', 'status' => 'OPEN', 'user_id' => $user->id,
            'category_id' => Category::create(['name' => 'Pothole', 'name_ar' => 'حفرة'])->id,
            'city_id' => City::create(['name' => 'Salé', 'active' => true])->id,
        ]);

        $urls = [
            route('home'), route('reports.index'), route('reports.create'), route('reports.show', $report),
            route('reports.edit', $report), route('dashboard'), route('profile.edit'), '/help', '/about',
            '/contact', '/privacy', '/terms', '/no-such-page',
        ];

        foreach (['en', 'fr', 'ar'] as $locale) {
            $names = [];
            foreach ($urls as $url) {
                $html = $this->actingAs($user)->withSession(['locale' => $locale])->get($url)->getContent();
                $this->assertSame(1, preg_match('~<title>(.*?)</title>~s', $html, $match), $url);
                $this->assertStringContainsString('Madinup', $match[1], $url);
                $names[$url] = $match[1];
            }

            $this->assertNotContains('Madinup', $names);
            $this->assertSame(count($urls), count(array_unique($names)), "Two pages share a tab name in {$locale}: " . json_encode($names, JSON_UNESCAPED_UNICODE));
            $this->assertSame('Trou &lt;rue&gt; &amp; trottoir - Madinup', $names[route('reports.show', $report)]);
        }
    }

    public function test_pages_carry_the_site_icon(): void
    {
        foreach ([route('home'), route('login')] as $url) {
            $this->get($url)->assertSee('favicon.ico?v=1', false)->assertSee('apple-touch-icon.png?v=1', false);
        }

        foreach (['favicon.ico', 'favicon-96.png', 'apple-touch-icon.png'] as $file) {
            $this->assertGreaterThan(0, filesize(public_path($file)), $file);
        }
    }
}
