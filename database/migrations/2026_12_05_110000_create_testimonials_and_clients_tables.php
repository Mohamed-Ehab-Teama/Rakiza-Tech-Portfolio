<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Social proof on the home page ("What clients say" section):
 *  - testimonials: what a client said about working with us
 *  - clients:      the logos of companies we worked for
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name');                         // the person, e.g. "Dr. Sara Ali"
            $table->string('role')->nullable();             // e.g. "Owner"
            $table->string('company')->nullable();          // e.g. "Nile Dental Clinic"
            $table->text('quote');
            $table->unsignedTinyInteger('rating')->nullable(); // 1–5 stars; empty = no stars
            $table->string('photo_path')->nullable();       // small round photo; else initials
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_path')->nullable();        // without a logo the name is shown
            $table->string('url')->nullable();              // optional link to their site
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
        Schema::dropIfExists('testimonials');
    }
};
