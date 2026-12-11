<?php

namespace App\Http\Middleware;

use App\Services\DemoSandbox;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PreventDemoWriteAccess
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        // Akun Owner asli dan Superadmin tidak terpengaruh.
        if (
            ! $user ||
            ! DemoSandbox::isDemoEmail($user->email)
        ) {
            return $next($request);
        }

        $sandbox = app(DemoSandbox::class);

        // Periksa apakah sesi demo masih berlaku.
        if (! $sandbox->isValid($request)) {

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Sesi demo sudah berakhir. Silakan mulai demo kembali.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 401);
            }

            return redirect()
                ->route('login')
                ->withErrors([
                    'demo' => $message,
                ]);
        }

        // Daftar route yang boleh diubah dalam simulasi.
        $allowedWriteRoutes = [
            'products.store',
            'products.update',
            'products.destroy',

            'sales.store',
            'sales.update',
            'sales.destroy',

            'expenses.store',
            'expenses.update',
            'expenses.destroy',

            'customers.store',
            'customers.update',
            'customers.destroy',

            'channels.select',
            'channels.custom.store',
        ];

        $isWriteRequest = ! in_array(
            $request->method(),
            ['GET', 'HEAD', 'OPTIONS'],
            true
        );

        $routeName = $request->route()?->getName();

        // Blokir perubahan akun dan layanan eksternal.
        if (
            $isWriteRequest &&
            ! in_array(
                $routeName,
                $allowedWriteRoutes,
                true
            )
        ) {
            $message = 'Fitur ini tidak tersedia dalam mode demo. '
                . 'Silakan buat akun untuk menggunakan fitur tersebut.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            return back()->withErrors([
                'demo' => $message,
            ]);
        }

        // Gunakan database simulasi selama controller berjalan.
        return $sandbox->run(
            $request,
            $user,
            function () use ($request, $next) {

                $response = $next($request);

                $response->headers->set(
                    'Cache-Control',
                    'private, no-store, no-cache, must-revalidate'
                );

                return $response;
            }
        );
    }
}
