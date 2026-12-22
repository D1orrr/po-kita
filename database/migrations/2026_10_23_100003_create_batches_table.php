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
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('status');
            // DATETIME, not TIMESTAMP: MariaDB 10.4 (XAMPP) gives the first required TIMESTAMP column
            // ON UPDATE CURRENT_TIMESTAMP and refuses to create the second one.
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->string('dp_type');
            $table->unsignedInteger('dp_value');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
