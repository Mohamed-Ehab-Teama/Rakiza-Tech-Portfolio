<?php

namespace App\Http\Controllers\Admin;

use App\Models\Client;
use Illuminate\Database\Eloquent\Model;

/**
 * Dashboard → Client logos (the logo row in the "What clients say" section).
 */
class ClientController extends ResourceController
{
    protected static string $area = 'clients';

    protected function model(): string
    {
        return Client::class;
    }

    protected function labels(): array
    {
        return [
            'singular' => 'Client logo',
            'plural' => 'Client logos',
            'route' => 'clients',
            'description' => 'Logos of companies you worked for, shown in a row on the home page. Ask before using a client\'s logo.',
        ];
    }

    protected function searchable(): array
    {
        return ['name', 'url'];
    }

    protected function columns(): array
    {
        return [
            'Name' => 'name',
            'Logo' => fn (Client $c) => $c->logo_path ? 'Yes' : 'No (name shown)',
            'Link' => 'url',
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            'name' => [
                'translatable' => true,
                'section' => 'Client', 'label' => 'Company name', 'type' => 'text', 'width' => 'half',
                'rules' => ['required', 'string', 'max:120'],
                'help' => 'Also the logo\'s description for screen readers and Google.',
            ],
            'url' => [
                'section' => 'Client', 'label' => 'Their website', 'type' => 'url', 'width' => 'half',
                'rules' => ['nullable', 'url', 'max:255'],
                'help' => 'Optional. Makes the logo a link.',
            ],
            'logo_path' => [
                'section' => 'Client', 'label' => 'Logo', 'type' => 'image',
                'directory' => 'clients',
                'optimize' => false,   // keep the transparent background
                'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
                'help' => 'A PNG with a transparent background looks best (max 1 MB, 2000 px). Logos are shown in one color and get their own colors on hover. Without a logo, the name is shown.',
            ],
            'is_published' => [
                'section' => 'Visibility', 'label' => 'Published (visible to visitors)', 'type' => 'boolean',
                'publish' => true, 'default' => true,
            ],
        ];
    }

    protected function publicUrl(Model $record): ?string
    {
        return $record->url;
    }
}
