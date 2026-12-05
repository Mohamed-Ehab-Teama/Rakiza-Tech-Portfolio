<?php

namespace App\Http\Requests;

use App\Models\ContactMessage;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for the website's contact form (anyone may send it).
 * Name, email and message are required; phone, service, budget and timeline
 * are optional and must be one of the choices shown in the form.
 */
class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9 ()-]{7,}$/'],
            'service' => ['nullable', 'string', Rule::in(static::serviceChoices())],
            'budget' => ['nullable', 'string', Rule::in(setting('contact_budgets'))],
            'timeline' => ['nullable', 'string', Rule::in(setting('contact_timelines'))],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
            'website' => ['nullable', 'string', 'max:255'],   // honeypot — must stay empty
        ];
    }

    /** The service choices in the form: the published services, then "Something else". */
    public static function serviceChoices(): array
    {
        return [...Service::published()->ordered()->pluck('title')->all(), ContactMessage::OTHER_SERVICE];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'name is required',
            'email.required' => 'a valid email is required',
            'email.email' => 'a valid email is required',
            'phone.regex' => 'a phone number has digits, spaces and + only',
            'service.in' => 'choose a service from the list',
            'budget.in' => 'choose a budget from the list',
            'timeline.in' => 'choose a timeline from the list',
            'message.required' => "message can't be empty",
            'message.min' => 'message is too short',
        ];
    }

    /** Without JavaScript, show the errors at the contact section, not the top of the page. */
    protected function getRedirectUrl(): string
    {
        return route('home').'#contact';
    }

    /** Spam bots fill in every field, including the hidden "website" one. */
    public function isSpam(): bool
    {
        return filled($this->input('website'));
    }
}
