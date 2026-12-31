<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class CitizenPagesTranslationTest extends TestCase
{
    use RefreshDatabase;

    public static function languages(): array
    {
        return ['French' => ['fr'], 'Arabic' => ['ar']];
    }

    #[DataProvider('languages')]
    public function test_every_text_on_the_citizen_pages_is_translated(string $locale): void
    {
        $translated = json_decode(file_get_contents(lang_path("$locale.json")), true, flags: JSON_THROW_ON_ERROR);
        $missing = [];

        foreach (Finder::create()->files()->in(resource_path('views'))->exclude(['admin', 'components/admin', 'vendor'])->name('*.blade.php') as $file) {
            preg_match_all('/(?:__|trans_choice)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"([^"$]*)")\s*[,)]/', $file->getContents(), $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $key = $match[1] !== '' ? stripslashes($match[1]) : $match[2];
                if (! array_key_exists($key, $translated)) {
                    $missing[$file->getRelativePathname()][] = $key;
                }
            }
        }

        $this->assertSame([], $missing);
    }

    #[DataProvider('languages')]
    public function test_form_errors_speak_the_page_language(string $locale): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['locale' => $locale])
            ->from(route('profile.edit'))
            ->put(route('password.update'), ['current_password' => 'wrong', 'password' => 'short', 'password_confirmation' => 'other']);

        $errors = implode(' ', session('errors')->updatePassword->all());

        $this->assertStringNotContainsString('password', $errors);
        $this->assertStringContainsString(['fr' => 'Le mot de passe est incorrect.', 'ar' => 'كلمة المرور غير صحيحة.'][$locale], $errors);
    }
}
