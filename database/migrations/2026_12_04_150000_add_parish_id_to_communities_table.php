<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->foreignId('parish_id')
                ->nullable()
                ->after('id')
                ->constrained('parishes')
                ->nullOnDelete();

            $table->dropUnique(['name']);
            $table->unique(['parish_id', 'name']);
        });

        // Asociar comunidades existentes de Lagunillas a su parroquia (dejando "Otra Comunidad / Sector" como global)
        $lagunillasParishId = DB::table('parishes')
            ->join('municipalities', 'parishes.municipality_id', '=', 'municipalities.id')
            ->join('states', 'municipalities.state_id', '=', 'states.id')
            ->where('parishes.name', 'Lagunillas')
            ->where('municipalities.name', 'Sucre')
            ->where('states.name', 'Mérida')
            ->value('parishes.id');

        if ($lagunillasParishId) {
            DB::table('communities')
                ->whereNull('parish_id')
                ->where('name', '!=', 'Otra Comunidad / Sector')
                ->update(['parish_id' => $lagunillasParishId]);
        }
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->dropUnique(['parish_id', 'name']);
            $table->dropConstrainedForeignId('parish_id');
            $table->unique('name');
        });
    }
};
