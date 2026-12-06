<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parishes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->string('name', 120);
            $table->timestamps();

            $table->unique(['municipality_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parishes');
    }
};
