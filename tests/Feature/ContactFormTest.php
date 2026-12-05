<?php

namespace Tests\Feature;

use App\Mail\NewContactMessage;
use App\Models\ContactMessage;
use App\Models\Service;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * POST /contact — the website's contact form.
 */
class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private array $valid = [
        'name' => 'Sara Ali',
        'email' => 'sara@example.com',
        'message' => 'We need a booking website for our clinic.',
    ];

    public function test_a_valid_message_is_saved_and_answers_json(): void
    {
        Mail::fake();

        $this->postJson('/contact', $this->valid)
            ->assertOk()
            ->assertJsonFragment(['message' => "Message sent. We'll get back to you within 24h."]);

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'sara@example.com',
            'read_at' => null,
        ]);
    }

    public function test_invalid_input_returns_field_errors(): void
    {
        $this->postJson('/contact', ['name' => '', 'email' => 'nope', 'message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'message']);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_honeypot_submissions_look_successful_but_are_not_saved(): void
    {
        $this->postJson('/contact', $this->valid + ['website' => 'http://spam.example'])
            ->assertOk();

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_form_without_javascript_redirects_back_to_the_contact_section(): void
    {
        Mail::fake();

        $this->post('/contact', $this->valid)
            ->assertRedirect(route('home').'#contact')
            ->assertSessionHas('contact_status');

        $this->post('/contact', ['name' => '', 'email' => '', 'message' => ''])
            ->assertRedirect(route('home').'#contact')
            ->assertSessionHasErrors(['name', 'email', 'message']);
    }

    public function test_the_form_is_rate_limited(): void
    {
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/contact', $this->valid)->assertOk();
        }

        $this->postJson('/contact', $this->valid)->assertStatus(429);
        $this->assertDatabaseCount('contact_messages', 5);
    }

    public function test_owner_is_emailed_when_notifications_are_on(): void
    {
        Mail::fake();
        app(Settings::class)->set(['contact_email' => 'owner@rakiza.example', 'notify_new_messages' => true]);

        $this->postJson('/contact', $this->valid)->assertOk();

        Mail::assertSent(NewContactMessage::class, function (NewContactMessage $mail) {
            return $mail->hasTo('owner@rakiza.example')
                && $mail->hasReplyTo('sara@example.com')
                && $mail->contactMessage->is(ContactMessage::first());
        });
    }

    public function test_no_email_when_notifications_are_off(): void
    {
        Mail::fake();
        app(Settings::class)->set(['notify_new_messages' => false]);

        $this->postJson('/contact', $this->valid)->assertOk();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_project_details_are_saved_with_the_message(): void
    {
        Mail::fake();
        Service::factory()->create(['title' => 'Web Apps', 'is_published' => true]);

        $this->postJson('/contact', $this->valid + [
            'phone' => '+20 100 123 4567',
            'service' => 'Web Apps',
            'budget' => '15,000 – 50,000 EGP',
            'timeline' => 'Within a month',
        ])->assertOk();

        $message = ContactMessage::sole();
        $this->assertSame('+20 100 123 4567', $message->phone);
        $this->assertSame(['Phone' => '+20 100 123 4567', 'Service' => 'Web Apps', 'Budget' => '15,000 – 50,000 EGP', 'Timeline' => 'Within a month'], $message->details());
        $this->assertSame('https://wa.me/201001234567', $message->whatsappUrl());
    }

    public function test_the_details_are_optional_and_must_be_one_of_the_choices(): void
    {
        Mail::fake();
        Service::factory()->create(['title' => 'Draft service', 'is_published' => false]);

        $this->postJson('/contact', $this->valid)->assertOk();   // none of them given

        $this->postJson('/contact', $this->valid + [
            'phone' => 'call me maybe',
            'service' => 'Draft service',     // not published → not a choice
            'budget' => '1 billion EGP',
            'timeline' => 'yesterday',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone', 'service', 'budget', 'timeline']);

        $this->postJson('/contact', $this->valid + ['service' => ContactMessage::OTHER_SERVICE])->assertOk();
        $this->assertDatabaseCount('contact_messages', 2);
    }

    public function test_a_local_egyptian_mobile_gets_a_whatsapp_link_with_the_country_code(): void
    {
        $this->assertSame('https://wa.me/201001234567', (new ContactMessage(['phone' => '0100 123 4567']))->whatsappUrl());
        $this->assertNull((new ContactMessage(['phone' => '123']))->whatsappUrl());
    }

    public function test_the_notification_email_lists_the_details(): void
    {
        $message = ContactMessage::factory()->create([
            'name' => 'Sara Ali', 'phone' => '01001234567', 'service' => 'Web Apps', 'budget' => null, 'timeline' => 'Within a month',
        ]);

        $text = (new NewContactMessage($message))->render();

        $this->assertStringContainsString('Service:  Web Apps', $text);
        $this->assertStringContainsString('Timeline: Within a month', $text);
        $this->assertStringNotContainsString('Budget', $text);
        $this->assertStringContainsString('https://wa.me/201001234567', $text);
    }

    public function test_the_form_offers_the_published_services_and_can_preselect_one(): void
    {
        Service::factory()->create(['title' => 'Mobile Apps', 'is_published' => true]);

        $this->get('/?service=Mobile%20Apps')
            ->assertOk()
            ->assertSee('<option value="Mobile Apps" selected>', false)
            ->assertSee('<option value="'.ContactMessage::OTHER_SERVICE.'"', false)
            ->assertSee('data-contact-service="Mobile Apps"', false);
    }

    public function test_whatsapp_buttons_follow_the_settings(): void
    {
        app(Settings::class)->set(['whatsapp_number' => '+20 109 016 6589', 'whatsapp_text' => 'Hi there', 'whatsapp_float' => true]);

        $this->get('/')->assertOk()
            ->assertSee('https://wa.me/201090166589?text=Hi%20there', false)
            ->assertSee('class="whatsapp-float"', false);

        app(Settings::class)->set(['whatsapp_float' => false]);
        $this->get('/')->assertDontSee('class="whatsapp-float"', false)->assertSee('wa.me/201090166589', false);

        app(Settings::class)->set(['whatsapp_number' => '']);
        $this->get('/')->assertDontSee('wa.me', false);
    }
}
