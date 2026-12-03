<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KI-Calls werden jetzt pro Funktion (Meta, Alt-Text, SEO-Text) gezählt.
 * Dafür muss "feature" Teil des Tages-Schlüssels sein.
 * Neuer Index zuerst anlegen: der Fremdschlüssel auf user_id braucht immer einen Index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_usages', function (Blueprint $table) {
            $table->unique(['user_id', 'service', 'feature', 'usage_date'], 'unique_daily_feature_usage');
        });
        Schema::table('api_usages', function (Blueprint $table) {
            $table->dropUnique('unique_daily_usage');
        });
    }

    public function down(): void
    {
        Schema::table('api_usages', function (Blueprint $table) {
            $table->unique(['user_id', 'service', 'usage_date'], 'unique_daily_usage');
        });
        Schema::table('api_usages', function (Blueprint $table) {
            $table->dropUnique('unique_daily_feature_usage');
        });
    }
};
