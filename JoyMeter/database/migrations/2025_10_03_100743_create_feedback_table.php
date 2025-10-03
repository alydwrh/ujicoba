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
        Schema::create('feedback', function (Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('session_id')->index();
            $table->json('avg_scores');            // rata-rata probabilitas ekspresi
            $table->string('dominant_emotion');    // ekspresi dominan keseluruhan
            $table->unsignedTinyInteger('satisfaction'); // 0-100
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
