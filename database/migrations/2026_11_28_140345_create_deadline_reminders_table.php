<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per reminder sent, so the same reminder is never queued twice.
     * The deadline is part of the key: if a call's deadline moves, its reminders start over.
     */
    public function up(): void
    {
        Schema::create('deadline_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('call_id')->constrained()->cascadeOnDelete();
            $table->date('deadline');
            $table->unsignedSmallInteger('days_before');
            $table->timestamp('queued_at');

            $table->unique(['call_id', 'deadline', 'days_before']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deadline_reminders');
    }
};
