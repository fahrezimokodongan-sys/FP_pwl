<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — SIMDESIL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-xl border border-slate-200/80 overflow-hidden grid md:grid-cols-2">
        {{-- Panel Branding --}}
        <div class="bg-indigo-950 text-white p-8 md:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -top-20 -right-20 w-64 h-64 rounded-full bg-indigo-600/25 blur-2xl"></div>
            <div class="absolute -bottom-24 -left-16 w-64 h-64 rounded-full bg-indigo-500/20 blur-2xl"></div>

            <div class="relative z-10 flex items-center gap-3">
                <span class="w-11 h-11 rounded-2xl bg-indigo-600 flex items-center justify-center text-lg shadow-lg">
                    <i class="fa-solid fa-house-chimney-user"></i>
                </span>
                <div>
                    <p class="font-bold text-xl leading-tight tracking-tight">SIMDESIL</p>
                    <p class="text-xs text-indigo-200">Manajemen Desil Lapangan</p>
                </div>
            </div>

            <div class="relative z-10 my-10 space-y-4">
                <h1 class="text-2xl md:text-3xl font-bold leading-snug">
                    Pendataan &amp; verifikasi desil keluarga lebih tertata.
                </h1>
                <p class="text-sm text-indigo-200 leading-relaxed">
                    Masuk sesuai akun tugas Anda untuk menginput survei lapangan, memantau status verifikasi, atau meninjau data keluarga.
                </p>

                <div class="pt-2 space-y-2.5 text-xs text-indigo-100">
                    <div class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-indigo-900 flex items-center justify-center text-indigo-300"><i class="fa-solid fa-clipboard-list"></i></span>
                        <span>Surveyor — input &amp; pantau survei milik sendiri</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-indigo-900 flex items-center justify-center text-emerald-300"><i class="fa-solid fa-check-double"></i></span>
                        <span>Verifikator — periksa, setujui, atau beri catatan penolakan</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-indigo-900 flex items-center justify-center text-amber-300"><i class="fa-solid fa-shield-halved"></i></span>
                        <span>Admin — akses ringkasan data</span>
                    </div>
                </div>
            </div>

            <p class="relative z-10 text-[11px] text-indigo-300">&copy; {{ date('Y') }} SIMDESIL — Sistem Informasi Desil Desa</p>
        </div>

        {{-- Panel Form Login --}}
        <div class="p-8 md:p-10 flex flex-col justify-center">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-800">Masuk ke Akun</h2>
                <p class="text-sm text-slate-500 mt-1">Gunakan username dan password yang terdaftar.</p>
            </div>

            @if (session('sukses'))
                <div class="mb-4 bg-emerald-50 text-emerald-700 border border-emerald-200 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-check mt-0.5"></i>
                    <span>{{ session('sukses') }}</span>
                </div>
            @endif

            @if (session('error') || $errors->any())
                <div class="mb-4 bg-rose-50 text-rose-700 border border-rose-200 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <div class="space-y-0.5">
                        @if (session('error'))
                            <p>{{ session('error') }}</p>
                        @endif
                        @foreach ($errors->all() as $e)
                            <p>{{ $e }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ url('/login') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="username" class="block text-xs font-semibold text-slate-600 mb-1.5">Username</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <i class="fa-solid fa-user text-sm"></i>
                        </span>
                        <input id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                            placeholder="Masukkan username"
                            class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-600 mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                            placeholder="Masukkan password"
                            class="w-full pl-10 pr-11 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                        <button type="button" id="toggle-pw" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600" aria-label="Tampilkan password">
                            <i class="fa-regular fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <button class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-xl text-sm transition-colors shadow-sm flex items-center justify-center gap-2 mt-2">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Masuk</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        const btn = document.getElementById('toggle-pw');
        const pw = document.getElementById('password');
        btn.addEventListener('click', () => {
            const isHidden = pw.type === 'password';
            pw.type = isHidden ? 'text' : 'password';
            btn.innerHTML = isHidden
                ? '<i class="fa-regular fa-eye-slash text-sm"></i>'
                : '<i class="fa-regular fa-eye text-sm"></i>';
        });
    </script>
</body>
</html>
