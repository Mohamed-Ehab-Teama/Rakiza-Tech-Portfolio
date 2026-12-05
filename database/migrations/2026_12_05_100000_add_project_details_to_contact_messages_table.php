<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The contact form also asks (all optional): a phone / WhatsApp number,
 * which service, the budget and the timeline. Stored as the text the
 * visitor chose, so later changes to the choices never alter old messages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('phone', 40)->nullable()->after('email');
            $table->string('service', 150)->nullable()->after('phone');
            $table->string('budget', 100)->nullable()->after('service');
            $table->string('timeline', 100)->nullable()->after('budget');
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn(['phone', 'service', 'budget', 'timeline']);
        });
    }
};
