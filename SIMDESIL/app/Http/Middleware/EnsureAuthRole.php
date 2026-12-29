<?php

namespace App\Http\Middleware;

use App\Http\Controllers\ProfileController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $sessionUser = $request->session()->get('auth_user');
        if (! $sessionUser || empty($sessionUser['id_user'])) {
            return redirect('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = DB::table('users')
            ->select('id_user', 'nama_lengkap', 'username', 'role', 'is_active')
            ->where('id_user', $sessionUser['id_user'])
            ->first();

        if (! $user || ! (int) $user->is_active) {
            $request->session()->forget('auth_user');
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->with('error', 'Sesi tidak valid atau akun Anda sedang nonaktif.');
        }

        // Sinkronkan sesi dengan data terbaru di database
        $request->session()->put('auth_user', [
            'id_user' => $user->id_user,
            'nama_lengkap' => $user->nama_lengkap,
            'username' => $user->username,
            'role' => $user->role,
        ]);

        $request->attributes->set('authUser', $user);

        $pendingCount = $user->role === 'verifikator'
            ? DB::table('survei_keluarga')->where('status_verifikasi', 'menunggu')->count()
            : 0;

        View::share('authUser', $user);
        View::share('authAvatarUrl', ProfileController::avatarUrl((int) $user->id_user));
        View::share('pendingCount', $pendingCount);

        if (! empty($roles) && ! in_array($user->role, $roles, true)) {
            $labelRole = implode(' / ', array_map('ucfirst', $roles));

            return redirect('/')->with('error', "Akses ditolak. Halaman tersebut khusus untuk role {$labelRole}.");
        }

        return $next($request);
    }
}
