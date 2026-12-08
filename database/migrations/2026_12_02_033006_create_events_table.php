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
        Schema::create('events', function (Blueprint $table) {
            $table->id();                                   // BIGINT UNSIGNED, primary key
            $table->string('title', 150);
            $table->text('description');
            $table->dateTime('starts_at');
            $table->string('venue', 150);
            $table->unsignedInteger('capacity');
            $table->unsignedInteger('seats_taken')->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamps();                           // created_at, updated_at

            $table->index(['status', 'starts_at']);         // filter by status, ordered by date
            $table->index('starts_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
