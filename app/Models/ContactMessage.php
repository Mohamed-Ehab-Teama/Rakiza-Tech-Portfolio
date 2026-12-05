<?php

namespace App\Models;

use App\Support\Locales;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A message sent from the website's contact form.
 */
#[Fillable(['name', 'email', 'phone', 'service', 'budget', 'timeline', 'message', 'locale', 'ip_address', 'user_agent', 'read_at'])]
class ContactMessage extends Model
{
    use HasFactory;

    /** "Other" in the form's service list (anything not in the Services). */
    public const OTHER_SERVICE = 'Something else';

    /** The project details the visitor filled in: ['Service' => '…', …] (empty ones left out). */
    public function details(): array
    {
        return array_filter([
            'Phone' => $this->phone,
            'Service' => $this->service,
            'Budget' => $this->budget,
            'Timeline' => $this->timeline,
            // Only worth showing when it was not the main (English) site.
            'Sent from' => $this->locale && $this->locale !== Locales::default()
                ? (Locales::all()[$this->locale]['label'] ?? $this->locale).' site'
                : null,
        ], fn ($value) => filled($value));
    }

    /** A WhatsApp chat link to the visitor's phone number, or null. */
    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        // A local Egyptian mobile (01xxxxxxxxx) gets the country code +20.
        if (preg_match('/^01\d{9}$/', $digits)) {
            $digits = '2'.$digits;
        }

        return strlen($digits) >= 10 ? 'https://wa.me/'.$digits : null;
    }

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): void
    {
        if (! $this->isRead()) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }

    public function markAsUnread(): void
    {
        $this->forceFill(['read_at' => null])->save();
    }
}
