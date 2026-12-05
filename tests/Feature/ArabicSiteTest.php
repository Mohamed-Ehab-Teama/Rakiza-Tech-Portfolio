<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Service;
use App\Support\Settings;
use Database\Seeders\ArabicContentSeeder;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The Arabic site (/ar/…): same pages, Arabic texts, right to left.
 */
class ArabicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_pages_are_right_to_left_and_arabic(): void
    {
        $this->seed(ContentSeeder::class);
        $project = Project::published()->firstOrFail();

        foreach (['/ar', '/ar/projects', "/ar/projects/{$project->slug}", '/ar/privacy'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<html lang="ar" dir="rtl"', false)
                ->assertSee('css/rtl.css', false)
                ->assertSee('window.APP_I18N', false);
        }

        // The English site stays as it was.
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr"', false)
            ->assertDontSee('css/rtl.css', false)
            ->assertDontSee('window.APP_I18N', false);
    }

    public function test_interface_texts_come_from_lang_ar_json(): void
    {
        $this->get('/ar')->assertOk()->assertSee('من نحن')->assertSee('الخدمات');
        $this->get('/ar/projects')->assertOk()->assertSee('أعمال مختارة.');
    }

    public function test_every_page_links_to_itself_in_the_other_language(): void
    {
        $this->seed(ContentSeeder::class);
        $slug = Project::published()->firstOrFail()->slug;

        $this->get("/projects/{$slug}")
            ->assertSee('href="'.url("/ar/projects/{$slug}").'"', false)
            ->assertSee('hreflang="ar" href="'.url("/ar/projects/{$slug}").'"', false)
            ->assertSee('hreflang="x-default" href="'.url("/projects/{$slug}").'"', false);

        $this->get("/ar/projects/{$slug}")
            ->assertSee('href="'.url("/projects/{$slug}").'"', false)
            ->assertSee('hreflang="en" href="'.url("/projects/{$slug}").'"', false)
            ->assertSee('<meta property="og:locale" content="ar_AR" />', false);
    }

    public function test_links_on_the_arabic_site_stay_on_the_arabic_site(): void
    {
        $this->seed(ContentSeeder::class);
        $slug = Project::published()->firstOrFail()->slug;

        $this->get('/ar/projects')
            ->assertSee('href="'.url("/ar/projects/{$slug}").'"', false)
            ->assertSee('href="'.url('/ar').'"', false);
    }

    public function test_route_helpers_build_urls_per_language(): void
    {
        $this->assertSame(url('/projects'), localized_route('projects.index', [], 'en'));
        $this->assertSame(url('/ar/projects'), localized_route('projects.index', [], 'ar'));

        app()->setLocale('ar');
        $this->assertSame(url('/ar/privacy'), localized_route('privacy'));

        $this->get('/ar/projects');
        $this->assertSame(url('/projects'), current_url_in('en'));
        $this->assertSame(url('/ar/projects'), current_url_in('ar'));
    }

    public function test_arabic_fields_are_shown_and_fall_back_to_english_when_empty(): void
    {
        $translated = Project::factory()->create([
            'title' => 'Clinic Booking', 'title_ar' => 'حجز العيادة',
            'summary' => 'Booking made easy.', 'summary_ar' => null,
        ]);

        $this->get("/ar/projects/{$translated->slug}")
            ->assertOk()
            ->assertSee('حجز العيادة')
            ->assertSee('Booking made easy.'); // no Arabic summary yet → the English one

        $this->get("/projects/{$translated->slug}")
            ->assertSee('Clinic Booking')
            ->assertDontSee('حجز العيادة');

        // The model: the twin on the Arabic site, the raw value always reachable.
        app()->setLocale('ar');
        $this->assertSame('حجز العيادة', $translated->title);
        $this->assertSame('Booking made easy.', $translated->summary);
        $this->assertSame('Clinic Booking', $translated->getRawOriginal('title'));
        app()->setLocale('en');
        $this->assertSame('Clinic Booking', $translated->title);

        $this->assertContains('title_ar', $translated->getFillable());
    }

    public function test_settings_have_arabic_twins_with_their_own_defaults(): void
    {
        app()->setLocale('ar');
        $this->assertSame('حلول رقمية: مواقع وأنظمة وتطبيقات', setting('tagline'));
        $this->assertSame('Digital Solutions: Websites, Systems & Apps', setting('tagline', null, false));
        $this->assertSame('ركيزة تك', setting('site_name'));

        // An emptied Arabic twin falls back to the English text.
        app(Settings::class)->set(['tagline' => 'Custom tagline', 'tagline_ar' => '']);
        $this->assertSame('Custom tagline', setting('tagline'));

        // Lines settings split Arabic text correctly (UTF-8).
        $this->assertContains('أقل من 15,000 جنيه', setting('contact_budgets'));

        app()->setLocale('en');
        $this->assertSame('Custom tagline', setting('tagline'));
    }

    public function test_the_arabic_contact_form_accepts_arabic_choices_and_remembers_the_language(): void
    {
        Mail::fake();
        $service = Service::factory()->create(['title' => 'Apps', 'title_ar' => 'التطبيقات', 'is_published' => true]);

        $this->postJson('/ar/contact', [
            'name' => 'سارة علي',
            'email' => 'sara@example.com',
            'service' => 'التطبيقات',
            'budget' => 'أقل من 15,000 جنيه',
            'message' => 'نحتاج إلى موقع حجز لعيادتنا.',
        ])->assertOk()->assertJsonStructure(['message']);

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'sara@example.com',
            'service' => 'التطبيقات',
            'locale' => 'ar',
        ]);
        $this->assertNotNull($service);

        // Errors come back in Arabic.
        $this->postJson('/ar/contact', ['name' => '', 'email' => 'x', 'message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'message']);
        $this->assertDoesNotMatchRegularExpression('/[a-z]{4}/i', $this->postJson('/ar/contact', [])->json('errors.name.0'));
    }

    public function test_error_pages_follow_the_language_of_the_url(): void
    {
        $this->get('/ar/projects/no-such-project')
            ->assertNotFound()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSee('href="'.url('/ar').'"', false);

        $this->get('/projects/no-such-project')
            ->assertNotFound()
            ->assertSee('<html lang="en" dir="ltr"', false);
    }

    public function test_the_sitemap_lists_both_languages_with_alternates(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.url('/').'</loc>', false)
            ->assertSee('<loc>'.url('/ar').'</loc>', false)
            ->assertSee('hreflang="ar" href="'.url('/ar').'"', false)
            ->assertSee('hreflang="x-default"', false);
    }

    public function test_the_dashboard_forms_show_and_save_arabic_fields(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->get('/admin/projects/create')
            ->assertOk()
            ->assertSee('name="title_ar"', false)
            ->assertSee('dir="rtl"', false);

        $this->actingAs($admin)->post('/admin/projects', [
            'title' => 'Clinic Booking',
            'title_ar' => 'حجز العيادة',
            'visual' => 'map',
        ])->assertRedirect('/admin/projects');
        $this->assertDatabaseHas('projects', ['title' => 'Clinic Booking', 'title_ar' => 'حجز العيادة']);

        $this->actingAs($admin)->get('/admin/settings/general')
            ->assertOk()
            ->assertSee('name="tagline_ar"', false);
    }

    public function test_the_arabic_content_seeder_never_overwrites_typed_text(): void
    {
        $this->seed(ContentSeeder::class);
        Service::where('title', 'Apps')->update(['title_ar' => 'نص كتبه المدير']);

        $this->seed(ArabicContentSeeder::class);
        $this->seed(ArabicContentSeeder::class); // safe to run twice

        $this->assertSame('نص كتبه المدير', Service::where('title', 'Apps')->value('title_ar'));
        $this->assertSame('الكود', Service::where('title', 'Code')->value('title_ar'));
    }
}
