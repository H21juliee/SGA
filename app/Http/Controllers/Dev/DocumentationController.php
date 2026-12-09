<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Services\Docs\SectionDocDataProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controlador oculto para visualizar la documentación técnica del sistema (solo desarrolladores).
 */
class DocumentationController extends Controller
{
    public function index(Request $request, SectionDocDataProvider $provider, ?string $section = null): Response
    {
        $this->ensureEnabled();

        if (!$this->isUnlocked($request)) {
            return Inertia::render('Dev/Docs/Index', [
                'unlocked' => false,
                'navigation' => null,
                'currentSection' => null,
            ]);
        }

        $navigation = $provider->getNavigationTree();
        $defaultKey = $navigation['groups'][0]['items'][0]['key'] ?? 'dashboard';
        $targetKey = $section ?? $defaultKey;

        $currentSection = $provider->getSectionDetail($targetKey);
        if ($currentSection === null) {
            abort(404);
        }

        return Inertia::render('Dev/Docs/Index', [
            'unlocked' => true,
            'navigation' => $navigation,
            'currentSection' => $currentSection,
        ]);
    }

    public function unlock(Request $request): RedirectResponse
    {
        $this->ensureEnabled();

        $validated = $request->validate([
            'key' => ['required', 'string'],
        ], [
            'key.required' => 'Ingresa la clave de acceso para desarrolladores.',
        ]);

        $expectedKey = (string) config('dev_docs.key', '');
        if ($expectedKey === '' || !hash_equals($expectedKey, $validated['key'])) {
            return back()->withErrors([
                'key' => 'La clave de desarrollador es incorrecta.',
            ]);
        }

        $request->session()->put('dev_docs_unlocked', true);

        return redirect()->route('dev.docs.index');
    }

    public function lock(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $request->session()->forget('dev_docs_unlocked');

        return redirect()->route('dev.docs.index');
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $this->ensureEnabled();

        if (!$this->isUnlocked($request)) {
            abort(403);
        }

        Artisan::call('docs:sections');

        return back()->with('success', 'Documentación regenerada desde el código fuente.');
    }

    private function ensureEnabled(): void
    {
        if (!config('dev_docs.enabled') || (string) config('dev_docs.key', '') === '') {
            abort(404);
        }
    }

    private function isUnlocked(Request $request): bool
    {
        return $request->session()->get('dev_docs_unlocked', false) === true;
    }
}
