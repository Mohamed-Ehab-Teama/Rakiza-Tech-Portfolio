<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * One screenshot in a project's gallery. Managed on the project's edit page
 * (Admin\ProjectGalleryController); the file is deleted with the record.
 */
#[Fillable(['project_id', 'path', 'caption', 'sort_order'])]
class ProjectImage extends Model
{
    use HasFactory, HasTranslations;

    /** Texts with an Arabic twin column (title_ar…), see Concerns\HasTranslations. */
    protected array $translatable = ['caption'];

    /** How many images one project may have. */
    public const MAX_PER_PROJECT = 24;

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        // New images go to the end of their project's gallery.
        static::creating(function (ProjectImage $image) {
            if (! $image->sort_order) {
                $image->sort_order = (int) static::where('project_id', $image->project_id)->max('sort_order') + 1;
            }
        });

        // Deleting the record deletes the file (also when its project is deleted: see Project).
        static::deleted(fn (ProjectImage $image) => Storage::disk('public')->delete($image->path));
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn () => asset('storage/'.$this->path));
    }
}
