<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('address_parish_id')->nullable()->after('address')->constrained('parishes')->nullOnDelete();
        });

        Schema::table('guardians', function (Blueprint $table) {
            $table->foreignId('address_parish_id')->nullable()->after('address')->constrained('parishes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('address_parish_id');
        });

        Schema::table('guardians', function (Blueprint $table) {
            $table->dropConstrainedForeignId('address_parish_id');
        });
    }
};
