<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Docs\SectionDocGenerator;
use Illuminate\Console\Command;

/**
 * Comando Artisan para generar documentación técnica y de validaciones por cada sección del sistema.
 */
class GenerateSectionDocsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'docs:sections
        {--section= : Generar únicamente una sección específica (ej. grades, admin-enrollments)}
        {--output=docs/secciones : Directorio de salida relativo a la raíz del proyecto}';

    /**
     * @var string
     */
    protected $description = 'Genera archivos Markdown con rutas, permisos y validaciones a nivel de código por cada sección del sistema';

    public function handle(SectionDocGenerator $generator): int
    {
        $section = $this->option('section');
        $outputOption = (string) $this->option('output');
        $outputDir = base_path(trim($outputOption, '/\\'));

        $this->info('Analizando rutas, controladores, FormRequests, Policies y Servicios...');

        $summary = $generator->generate(
            outputDir: $outputDir,
            filterSection: is_string($section) ? trim($section) : null,
        );

        if ($summary === []) {
            $this->warn('No se encontraron secciones que coincidan con el filtro indicado.');

            return self::FAILURE;
        }

        $rows = array_map(fn (array $item): array => [
            $item['section'],
            $item['routes'],
            $item['rules'],
            str_replace('\\', '/', $item['file']),
        ], $summary);

        $this->table(['Sección', 'Rutas', 'Reglas de campo', 'Archivo generado'], $rows);
        $this->info(sprintf('Documentación generada correctamente (%d secciones) en %s.', count($summary), $outputOption));

        return self::SUCCESS;
    }
}
