<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'webp'];

    public static function avatarDir(): string
    {
        return storage_path('app/avatars');
    }

    public static function findAvatarPath(int $userId): ?string
    {
        $dir = self::avatarDir();
        if (! is_dir($dir)) {
            return null;
        }

        foreach (self::ALLOWED_EXT as $ext) {
            $path = "{$dir}/user_{$userId}.{$ext}";
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    public static function avatarUrl(int $userId): ?string
    {
        $path = self::findAvatarPath($userId);
        if (! $path) {
            return null;
        }

        return url('/avatar/'.$userId).'?v='.filemtime($path);
    }

    private static function clearUserAvatars(int $userId): void
    {
        $dir = self::avatarDir();
        if (! is_dir($dir)) {
            return;
        }

        foreach (self::ALLOWED_EXT as $ext) {
            $path = "{$dir}/user_{$userId}.{$ext}";
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function edit(Request $request)
    {
        return view('profile');
    }

    public function update(Request $request)
    {
        $user = $request->attributes->get('authUser');
        $id = (int) $user->id_user;

        $data = $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            'username' => "required|string|max:50|alpha_dash|unique:users,username,{$id},id_user",
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.',
            'username.unique' => 'Username sudah digunakan akun lain.',
            'avatar.image' => 'File foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = strtolower((string) $file->guessExtension());
            if (! in_array($ext, self::ALLOWED_EXT, true)) {
                $ext = strtolower((string) $file->getClientOriginalExtension());
            }
            if (! in_array($ext, self::ALLOWED_EXT, true)) {
                return back()->with('error', 'Format foto profil tidak didukung.');
            }

            $dir = self::avatarDir();
            if (! is_dir($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            self::clearUserAvatars($id);
            $file->move($dir, "user_{$id}.{$ext}");
        }

        DB::table('users')->where('id_user', $id)->update([
            'nama_lengkap' => trim($data['nama_lengkap']),
            'username' => trim($data['username']),
        ]);

        $request->session()->put('auth_user', [
            'id_user' => $id,
            'nama_lengkap' => trim($data['nama_lengkap']),
            'username' => trim($data['username']),
            'role' => $user->role,
        ]);

        return back()->with('sukses', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->attributes->get('authUser');
        $id = (int) $user->id_user;

        $data = $request->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:6|confirmed',
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $current = DB::table('users')->where('id_user', $id)->value('password_hash');
        $storedHash = (string) $current;
        $isModernHash = str_starts_with($storedHash, '$2y$')
            || str_starts_with($storedHash, '$2a$')
            || str_starts_with($storedHash, '$2b$')
            || str_starts_with($storedHash, '$argon2');

        $valid = $isModernHash
            ? Hash::check($data['password_lama'], $storedHash)
            : hash_equals($storedHash, $data['password_lama']);

        if (! $valid) {
            return back()->with('error', 'Password lama tidak sesuai.');
        }

        DB::table('users')->where('id_user', $id)->update([
            'password_hash' => Hash::make($data['password_baru']),
        ]);

        return back()->with('sukses', 'Password berhasil diperbarui.');
    }

    public function deleteAvatar(Request $request)
    {
        $user = $request->attributes->get('authUser');
        self::clearUserAvatars((int) $user->id_user);

        return back()->with('sukses', 'Foto profil berhasil dihapus.');
    }

    public function serveAvatar($id)
    {
        $path = self::findAvatarPath((int) $id);
        if (! $path) {
            abort(404);
        }

        return response()->file($path, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
