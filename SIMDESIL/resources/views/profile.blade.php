@extends('layout')
@section('judul', 'Profil Saya')
@section('isi')
@php
    $user = $authUser;
    $kata = preg_split('/\s+/', trim($user->nama_lengkap));
    $inisial = strtoupper(mb_substr($kata[0] ?? 'U', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
@endphp

<div class="grid lg:grid-cols-2 gap-6 items-start">
    {{-- Edit Profil & Foto --}}
    <div class="kartu p-6 space-y-5">
        <h3 class="font-semibold flex items-center gap-2">
            <i class="fa-solid fa-id-badge text-indigo-600"></i>
            <span>Informasi Profil &amp; Foto</span>
        </h3>

        <form method="POST" action="{{ url('/profil') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="flex flex-wrap items-center gap-4 p-4 bg-slate-50 border border-slate-200 rounded-2xl">
                <div class="shrink-0">
                    @if (!empty($authAvatarUrl))
                        <img id="preview-avatar" src="{{ $authAvatarUrl }}" alt="Foto Profil" class="w-20 h-20 rounded-2xl object-cover border-2 border-indigo-200">
                        <span id="preview-inisial" class="hidden w-20 h-20 rounded-2xl bg-indigo-600 text-white text-2xl font-bold items-center justify-center">{{ $inisial }}</span>
                    @else
                        <img id="preview-avatar" src="" alt="Preview" class="hidden w-20 h-20 rounded-2xl object-cover border-2 border-indigo-200">
                        <span id="preview-inisial" class="w-20 h-20 rounded-2xl bg-indigo-600 text-white text-2xl font-bold flex items-center justify-center">{{ $inisial }}</span>
                    @endif
                </div>
                <div class="space-y-2 flex-1 min-w-[180px]">
                    <label class="block text-xs font-semibold text-slate-700">Foto Profil</label>
                    <input id="input-avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-100 file:text-indigo-700 hover:file:bg-indigo-200 cursor-pointer">
                    <p class="text-[11px] text-slate-500">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                </div>
            </div>

            <div>
                <label for="nama_lengkap" class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                <input id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $user->nama_lengkap) }}" required maxlength="100" class="isian">
            </div>

            <div>
                <label for="username" class="block text-xs font-semibold text-slate-600 mb-1">Username</label>
                <input id="username" name="username" value="{{ old('username', $user->username) }}" required maxlength="50" class="isian">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Peran / Role</label>
                <div class="px-3.5 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 capitalize">
                    {{ $user->role }}
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-1">
                <button class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm px-5 py-2.5 rounded-xl transition-colors">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Profil</span>
                </button>
            </div>
        </form>

        @if (!empty($authAvatarUrl))
            <form method="POST" action="{{ url('/profil/avatar') }}" onsubmit="return confirm('Hapus foto profil saat ini?')">
                @csrf
                @method('DELETE')
                <button class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600 hover:text-rose-700 hover:bg-rose-50 px-3 py-1.5 rounded-lg transition-colors">
                    <i class="fa-regular fa-trash-can"></i>
                    <span>Hapus Foto Profil</span>
                </button>
            </form>
        @endif
    </div>

    {{-- Ganti Password --}}
    <div class="kartu p-6 space-y-5">
        <h3 class="font-semibold flex items-center gap-2">
            <i class="fa-solid fa-key text-indigo-600"></i>
            <span>Ganti Password</span>
        </h3>

        <form method="POST" action="{{ url('/profil/password') }}" class="space-y-4">
            @csrf
            <div>
                <label for="password_lama" class="block text-xs font-semibold text-slate-600 mb-1">Password Lama</label>
                <input id="password_lama" type="password" name="password_lama" required autocomplete="current-password" class="isian">
            </div>

            <div>
                <label for="password_baru" class="block text-xs font-semibold text-slate-600 mb-1">Password Baru</label>
                <input id="password_baru" type="password" name="password_baru" required minlength="6" autocomplete="new-password" placeholder="Minimal 6 karakter" class="isian">
            </div>

            <div>
                <label for="password_baru_confirmation" class="block text-xs font-semibold text-slate-600 mb-1">Konfirmasi Password Baru</label>
                <input id="password_baru_confirmation" type="password" name="password_baru_confirmation" required minlength="6" autocomplete="new-password" class="isian">
            </div>

            <button class="inline-flex items-center gap-2 bg-slate-800 hover:bg-slate-900 text-white font-semibold text-sm px-5 py-2.5 rounded-xl transition-colors">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Perbarui Password</span>
            </button>
        </form>
    </div>
</div>

<script>
    const inputAvatar = document.getElementById('input-avatar');
    const previewImg = document.getElementById('preview-avatar');
    const previewInit = document.getElementById('preview-inisial');

    inputAvatar.addEventListener('change', () => {
        const file = inputAvatar.files?.[0];
        if (!file) return;
        const url = URL.createObjectURL(file);
        previewImg.src = url;
        previewImg.classList.remove('hidden');
        previewInit.classList.add('hidden');
        previewInit.classList.remove('flex');
    });
</script>
@endsection
