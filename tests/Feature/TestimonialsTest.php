<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Testimonials and client logos: the dashboard screens and the
 * "What clients say" section of the home page.
 */
class TestimonialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_section_is_hidden_until_something_is_published(): void
    {
        Testimonial::factory()->draft()->create(['quote' => 'A draft quote that nobody may see.']);
        Client::factory()->draft()->create(['name' => 'Hidden Client Co']);

        $this->get('/')->assertOk()
            ->assertDontSee('id="testimonials"', false)
            ->assertDontSee('A draft quote')
            ->assertDontSee('Hidden Client Co');
    }

    public function test_published_testimonials_and_logos_are_shown_in_order(): void
    {
        Testimonial::factory()->create(['name' => 'Second Person', 'quote' => 'Second quote here, great work.', 'sort_order' => 2, 'rating' => 4]);
        Testimonial::factory()->create(['name' => 'Dr. Sara Ali', 'role' => 'Owner', 'company' => 'Nile Dental', 'quote' => 'First quote <b>here</b>.', 'sort_order' => 1, 'rating' => null]);
        Client::factory()->create(['name' => 'Logo Less Co', 'url' => null]);

        $this->get('/')->assertOk()
            ->assertSee('id="testimonials"', false)
            ->assertSeeInOrder(['First quote', 'Second quote'])
            ->assertSee('First quote &lt;b&gt;here&lt;/b&gt;.', false)   // escaped
            ->assertSee('Owner · Nile Dental')
            ->assertSee('>SA</span>', false)                              // initials without "Dr."
            ->assertSee('aria-label="4 out of 5 stars"', false)
            ->assertSee('Logo Less Co');                                  // a client without a logo shows its name
    }

    public function test_an_editor_can_add_a_testimonial_and_a_logo(): void
    {
        Storage::fake('public');
        $editor = $this->userWithRole('Editor');

        $this->actingAs($editor)->get('/admin/testimonials')->assertOk()->assertSee('Testimonials');
        $this->actingAs($editor)->post('/admin/testimonials', [
            'name' => 'Omar Khaled', 'role' => 'CEO', 'company' => 'Garage Park',
            'quote' => 'They delivered the parking system on time and it just works.',
            'rating' => '5', 'is_published' => '1',
        ])->assertRedirect('/admin/testimonials');
        $this->assertDatabaseHas('testimonials', ['name' => 'Omar Khaled', 'rating' => 5, 'is_published' => true]);

        // A logo keeps its transparent PNG exactly as uploaded (no resizing to JPEG).
        $logo = UploadedFile::fake()->image('logo.png', 300, 100);
        $this->actingAs($editor)->post('/admin/clients', [
            'name' => 'Garage Park', 'url' => 'https://garage.example', 'logo_path' => $logo, 'is_published' => '1',
        ])->assertRedirect('/admin/clients');
        $client = Client::sole();
        $this->assertStringEndsWith('.png', $client->logo_path);
        $this->assertSame(file_get_contents($logo->getRealPath()), Storage::disk('public')->get($client->logo_path));

        $this->get('/')->assertSee('alt="Garage Park"', false)->assertSee('href="https://garage.example"', false);
    }

    public function test_quotes_and_ratings_are_validated(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post('/admin/testimonials', ['name' => '', 'quote' => 'short', 'rating' => '9'])
            ->assertSessionHasErrors(['name', 'quote', 'rating']);
        $this->assertDatabaseCount('testimonials', 0);
    }

    public function test_viewers_can_look_but_not_change(): void
    {
        $viewer = $this->userWithRole('Viewer');
        $testimonial = Testimonial::factory()->create();

        $this->actingAs($viewer)->get('/admin/testimonials')->assertOk();
        $this->actingAs($viewer)->get('/admin/clients')->assertOk();
        $this->actingAs($viewer)->get("/admin/testimonials/{$testimonial->id}/edit")->assertForbidden();
        $this->actingAs($viewer)->post('/admin/clients', ['name' => 'Nope'])->assertForbidden();
    }

    public function test_writers_without_publish_permission_save_drafts(): void
    {
        $writer = $this->userWithPermissions(['testimonials.view', 'testimonials.create']);

        $this->actingAs($writer)->post('/admin/testimonials', [
            'name' => 'Draft Writer', 'quote' => 'This should be saved as a draft only.', 'is_published' => '1',
        ])->assertRedirect('/admin/testimonials');

        $this->assertFalse(Testimonial::sole()->is_published);
    }
}
