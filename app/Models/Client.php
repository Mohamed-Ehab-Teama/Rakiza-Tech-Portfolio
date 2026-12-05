<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A company we worked for; its logo is shown in the "What clients say" section.
 */
#[Fillable(['name', 'logo_path', 'url', 'is_published', 'sort_order'])]
class Client extends Model
{
    use HasFactory, HasTranslations, Publishable, RecordsActivity, Sortable;

    /** Texts with an Arabic twin column (title_ar…), see Concerns\HasTranslations. */
    protected array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->logo_path ? asset('storage/'.$this->logo_path) : null);
    }
}
