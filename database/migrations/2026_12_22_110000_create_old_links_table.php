<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Links a store or a batch had before the seller changed them. Exactly one of the two ids is filled.
     */
    public function up(): void
    {
        Schema::create('old_links', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->index();
            $table->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('old_links');
    }
};
