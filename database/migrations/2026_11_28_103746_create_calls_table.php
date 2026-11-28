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
        Schema::create('calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('funder');
            $table->string('title');
            $table->string('url', 2048);
            $table->date('deadline');
            $table->unsignedInteger('max_amount_eur')->nullable();
            $table->string('region', 32);
            $table->string('individuals_eligible', 16)->default('unclear');
            $table->json('projects');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'deadline']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calls');
    }
};
