<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tracked_utm_params', function (Blueprint $table) {
            $table->string('gclid', 255)->nullable()->after('utm_content');
            $table->json('custom_params')->nullable()->after('referrer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tracked_utm_params', function (Blueprint $table) {
            $table->dropColumn(['gclid', 'custom_params']);
        });
    }
};
