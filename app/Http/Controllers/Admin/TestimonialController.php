<?php

namespace App\Http\Controllers\Admin;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;

/**
 * Dashboard → Testimonials (the quotes in the "What clients say" section).
 */
class TestimonialController extends ResourceController
{
    protected static string $area = 'testimonials';

    protected function model(): string
    {
        return Testimonial::class;
    }

    protected function labels(): array
    {
        return [
            'singular' => 'Testimonial',
            'plural' => 'Testimonials',
            'route' => 'testimonials',
            'description' => 'What clients say about working with you, shown on the home page. Only publish quotes the client agreed to share.',
        ];
    }

    protected function searchable(): array
    {
        return ['name', 'company', 'quote'];
    }

    protected function columns(): array
    {
        return [
            'Name' => 'name',
            'Company' => 'company',
            'Stars' => fn (Testimonial $t) => $t->rating ? str_repeat('★', $t->rating) : '—',
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'name' => [
                'section' => 'Who said it', 'label' => 'Name', 'type' => 'text', 'width' => 'half',
                'rules' => ['required', 'string', 'max:120'],
            ],
            'role' => [
                'translatable' => true,
                'section' => 'Who said it', 'label' => 'Job title', 'type' => 'text', 'width' => 'quarter',
                'rules' => ['nullable', 'string', 'max:80'],
                'help' => 'E.g. "Owner".',
            ],
            'company' => [
                'translatable' => true,
                'section' => 'Who said it', 'label' => 'Company', 'type' => 'text', 'width' => 'quarter',
                'rules' => ['nullable', 'string', 'max:120'],
            ],
            'photo_path' => [
                'section' => 'Who said it', 'label' => 'Photo', 'type' => 'image',
                'directory' => 'testimonials',
                'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'help' => 'Optional, square works best. Without one, their initials are shown.',
            ],
            'quote' => [
                'translatable' => true,
                'section' => 'What they said', 'label' => 'Quote', 'type' => 'textarea',
                'rules' => ['required', 'string', 'min:10', 'max:600'],
                'help' => 'Their own words, without quotation marks. Two or three sentences read best.',
            ],
            'rating' => [
                'section' => 'What they said', 'label' => 'Stars', 'type' => 'select', 'width' => 'quarter',
                'options' => ['' => 'No stars', 5 => '★★★★★ 5', 4 => '★★★★ 4', 3 => '★★★ 3', 2 => '★★ 2', 1 => '★ 1'],
                'rules' => ['nullable', 'integer', 'between:1,5'],
            ],
            'is_published' => [
                'section' => 'Visibility', 'label' => 'Published (visible to visitors)', 'type' => 'boolean',
                'publish' => true, 'default' => true,
            ],
        ];
    }
}
