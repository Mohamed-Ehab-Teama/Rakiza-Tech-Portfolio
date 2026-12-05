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
 * What a client said about working with us ("What clients say" section).
 */
#[Fillable(['name', 'role', 'company', 'quote', 'rating', 'photo_path', 'is_published', 'sort_order'])]
class Testimonial extends Model
{
    use HasFactory, HasTranslations, Publishable, RecordsActivity, Sortable;

    /** Texts with an Arabic twin column (title_ar…), see Concerns\HasTranslations. */
    protected array $translatable = ['role', 'company', 'quote'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo_path ? asset('storage/'.$this->photo_path) : null);
    }

    /** "Owner · Nile Dental Clinic" (either part may be missing). */
    protected function byline(): Attribute
    {
        return Attribute::get(fn () => collect([$this->role, $this->company])->filter()->implode(' · '));
    }

    /** "Sara Ali" → "SA" (shown when there is no photo). */
    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $words = preg_split('/\s+/u', trim(preg_replace('/^(dr|eng|mr|mrs|ms)\.?\s+/iu', '', $this->name))) ?: [];

            return mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 2)))) ?: '?';
        });
    }
}
