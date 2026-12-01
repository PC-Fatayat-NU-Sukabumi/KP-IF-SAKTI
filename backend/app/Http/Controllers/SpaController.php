<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class SpaController extends Controller
{
    public function home(): Response|RedirectResponse|View
    {
        try {
            if (auth()->check()) {
                return redirect('/dashboard');
            }
        } catch (\Throwable) {
            // Jangan sampai error sesi/DB memblokir tampilan halaman publik SPA.
        }

        if ($path = $this->findSpaPath()) {
            return $this->spaFileResponse($path);
        }

        return view('login');
    }

    public function showSpa(): BinaryFileResponse
    {
        if ($path = $this->findSpaPath()) {
            return $this->spaFileResponse($path);
        }

        abort(404);
    }

    public function csrfToken(): JsonResponse
    {
        return response()->json([
            'token' => csrf_token(),
        ]);
    }

    public function kegiatanIndex(Request $request): Response|RedirectResponse|View
    {
        try {
            if (auth()->check()) {
                $user = auth()->user();
                if ($user && $user->two_factor_enabled && ! $request->session()->get('two_factor_verified', false)) {
                    return redirect('/two-factor-challenge');
                }

                return app(KegiatanController::class)->index($request);
            }
        } catch (\Throwable) {
            // Jika pengecekan sesi gagal pada permintaan publik, fallback ke SPA.
        }

        if ($path = $this->findSpaPath()) {
            return $this->spaFileResponse($path);
        }

        return app(KegiatanController::class)->index($request);
    }

    public function kegiatanShow(Request $request, string $id): Response
    {
        if ($request->wantsJson() || $request->ajax()) {
            return app(KegiatanController::class)->show((int) $id);
        }

        try {
            if (auth()->check()) {
                return app(KegiatanController::class)->show((int) $id);
            }
        } catch (\Throwable) {
            // Lanjutkan fallback ke SPA publik.
        }

        if ($path = $this->findSpaPath()) {
            return $this->spaFileResponse($path);
        }

        return app(KegiatanController::class)->show((int) $id);
    }

    public function storageFallback(string $path): BinaryFileResponse
    {
        $baseDir = realpath(storage_path('app/public'));
        if ($baseDir === false) {
            abort(404);
        }

        $normalizedBase = rtrim($baseDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $fullPath = realpath($normalizedBase.ltrim($path, '/\\'));

        if ($fullPath === false || ! str_starts_with($fullPath, $normalizedBase) || ! is_file($fullPath)) {
            abort(404);
        }

        return response()->file($fullPath);
    }

    public function fallback(Request $request): BinaryFileResponse
    {
        if ($request->is('api/*') || $request->is('storage/*')) {
            abort(404);
        }

        if ($path = $this->findSpaPath()) {
            return $this->spaFileResponse($path);
        }

        abort(404);
    }

    private function spaFileResponse(string $path): BinaryFileResponse
    {
        return response()->file($path, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    private function findSpaPath(): ?string
    {
        foreach ([
            public_path('spa.html'),
            base_path('../frontend/dist/index.html'),
            public_path('../../frontend/dist/index.html'),
            '/var/www/frontend/index.html',
        ] as $path) {
            if ($this->isReadableFile($path)) {
                return $path;
            }
        }

        return null;
    }

    private function isReadableFile(string $path): bool
    {
        $openBasedir = (string) ini_get('open_basedir');
        if ($openBasedir !== '') {
            $allowed = false;

            foreach (explode(PATH_SEPARATOR, $openBasedir) as $dir) {
                if ($dir === '') {
                    continue;
                }

                $normalizedDir = rtrim($dir, '/\\');
                if (
                    $path === $normalizedDir
                    || str_starts_with($path, $normalizedDir.'/')
                    || str_starts_with($path, $normalizedDir.'\\')
                ) {
                    $allowed = true;
                    break;
                }
            }

            if (! $allowed) {
                return false;
            }
        }

        try {
            return is_file($path);
        } catch (\Throwable) {
            return false;
        }
    }
}
