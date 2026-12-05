<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Arabic site: an "_ar" twin column for every translatable text
 * (see the $translatable list of each model and Concerns\HasTranslations).
 * All optional: an empty twin shows the English text.
 */
return new class extends Migration
{
    /** table => [column => short "string" or long "text"] */
    private const COLUMNS = [
        'projects' => ['title_ar' => 'string', 'role_ar' => 'string', 'client_ar' => 'string', 'summary_ar' => 'text', 'description_ar' => 'text', 'seo_title_ar' => 'string', 'seo_description_ar' => 'text'],
        'websites' => ['name_ar' => 'string', 'client_ar' => 'string', 'category_ar' => 'string', 'description_ar' => 'text'],
        'services' => ['title_ar' => 'string', 'description_ar' => 'text'],
        'skill_categories' => ['name_ar' => 'string', 'meta_ar' => 'string'],
        'metrics' => ['label_ar' => 'string', 'short_label_ar' => 'string', 'badge_ar' => 'string', 'note_ar' => 'string'],
        'testimonials' => ['role_ar' => 'string', 'company_ar' => 'string', 'quote_ar' => 'text'],
        'clients' => ['name_ar' => 'string'],
        'project_images' => ['caption_ar' => 'string'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column => $type) {
                    $blueprint->{$type}($column)->nullable();
                }
            });
        }

        // Which language of the site a contact message was sent from ("en", "ar").
        Schema::table('contact_messages', fn (Blueprint $table) => $table->string('locale', 5)->nullable()->after('timeline'));
    }

    public function down(): void
    {
        Schema::table('contact_messages', fn (Blueprint $table) => $table->dropColumn('locale'));

        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn(array_keys($columns)));
        }
    }
};
