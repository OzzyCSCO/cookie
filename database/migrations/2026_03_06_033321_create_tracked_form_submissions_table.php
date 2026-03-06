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
        Schema::create('tracked_form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracked_visitor_id')->constrained('tracked_visitors')->cascadeOnDelete();
            $table->string('email', 320)->nullable();
            $table->string('form_identifier', 255)->nullable();
            $table->string('page_url', 2048)->nullable();
            $table->json('utm_snapshot')->nullable();
            $table->json('extra_fields')->nullable();
            $table->timestamps();

            $table->index('tracked_visitor_id');
            $table->index('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tracked_form_submissions');
    }
};
