<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Dashboard') — SIMDESIL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .kartu { background:#fff; border:1px solid #e2e8f0; border-radius:1rem; box-shadow:0 1px 2px #0000000d; }
        .isian { width:100%; padding:.625rem .75rem; background:#f8fafc; border:1px solid #e2e8f0; border-radius:.75rem; font-size:.875rem; }
        .isian:focus { outline:none; border-color:#6366f1; box-shadow:0 0 0 3px #6366f120; background:#fff; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen md:flex">
    @php
        $user = $authUser ?? null;
        $role = $user->role ?? '';
        $inisial = '';
        if ($user) {
            $kata = preg_split('/\s+/', trim($user->nama_lengkap));
            $inisial = strtoupper(mb_substr($kata[0] ?? 'U', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
        }
        $roleBadge = [
            'admin' => 'bg-amber-400/20 text-amber-200 border-amber-400/30',
            'surveyor' => 'bg-sky-400/20 text-sky-200 border-sky-400/30',
            'verifikator' => 'bg-emerald-400/20 text-emerald-200 border-emerald-400/30',
        ][$role] ?? 'bg-indigo-800 text-indigo-100 border-indigo-700';

        $menu = [['/', 'fa-chart-pie', 'Dashboard', request()->is('/')]];
        if ($role === 'surveyor') {
            $menu[] = ['/survei', 'fa-clipboard-list', 'Form Survei Keluarga', request()->is('survei')];
        }
        if ($role === 'verifikator') {
            $menu[] = ['/verifikasi', 'fa-check-double', 'Verifikasi Data', request()->is('verifikasi')];
        }
        $menu[] = ['/profil', 'fa-user-gear', 'Profil Saya', request()->is('profil')];
    @endphp

    {{-- Backdrop mobile --}}
    <div id="sidebar-backdrop" class="fixed inset-0 bg-slate-950/50 z-30 hidden md:hidden"></div>

    {{-- Sidebar --}}
    <aside id="sidebar" class="fixed md:static inset-y-0 left-0 z-40 w-64 shrink-0 bg-indigo-950 text-indigo-200 flex flex-col transform -translate-x-full md:translate-x-0 transition-transform duration-200">
        <div class="px-6 py-5 flex items-center justify-between gap-3 border-b border-indigo-900">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <span class="w-10 h-10 bg-indigo-600 text-white rounded-xl flex items-center justify-center"><i class="fa-solid fa-house-chimney-user"></i></span>
                <div>
                    <p class="font-bold text-white text-lg leading-tight">SIMDESIL</p>
                    <p class="text-[11px] text-indigo-300">Manajemen Desil Lapangan</p>
                </div>
            </a>
            <button type="button" id="sidebar-close" class="md:hidden text-indigo-300 hover:text-white p-1" aria-label="Tutup menu">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <nav class="p-4 space-y-1.5 text-sm font-medium flex-1">
            @foreach ($menu as [$url, $ikon, $nama, $aktif])
                <a href="{{ url($url) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ $aktif ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-indigo-900/80' }}">
                    <i class="fa-solid {{ $ikon }} w-5 text-center"></i>
                    <span>{{ $nama }}</span>
                    @if ($url === '/verifikasi' && ($pendingCount ?? 0) > 0)
                        <span class="ml-auto bg-amber-400 text-indigo-950 text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        @if ($user)
            <div class="p-4 border-t border-indigo-900 space-y-3">
                <a href="{{ url('/profil') }}" class="flex items-center gap-3 p-2.5 rounded-xl bg-indigo-900/60 hover:bg-indigo-900 transition-colors">
                    @if (!empty($authAvatarUrl))
                        <img src="{{ $authAvatarUrl }}" alt="Avatar {{ $user->nama_lengkap }}" class="w-10 h-10 rounded-full object-cover border border-indigo-400/50 shrink-0">
                    @else
                        <span class="w-10 h-10 rounded-full bg-indigo-600 text-white text-xs font-bold flex items-center justify-center shrink-0">{{ $inisial }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-white truncate">{{ $user->nama_lengkap }}</p>
                        <span class="inline-block mt-0.5 text-[10px] font-semibold uppercase tracking-wide px-2 py-0.5 rounded-full border {{ $roleBadge }}">{{ $role }}</span>
                    </div>
                </a>

                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-indigo-200 hover:text-white bg-indigo-900/40 hover:bg-rose-600/80 transition-colors">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        @endif
    </aside>

    {{-- Konten Utama --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3.5 flex justify-between items-center gap-3 sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" id="sidebar-open" class="md:hidden w-9 h-9 rounded-xl border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-50" aria-label="Buka menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-bold truncate">@yield('judul')</h1>
                    <p class="text-[11px] text-slate-500 hidden sm:block">
                        <i class="fa-regular fa-calendar mr-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </p>
                </div>
            </div>

            @if ($user)
                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <a href="{{ url('/profil') }}" class="flex items-center gap-2.5 pl-1 pr-3 py-1 rounded-full bg-slate-50 hover:bg-slate-100 border border-slate-200 transition-colors">
                        @if (!empty($authAvatarUrl))
                            <img src="{{ $authAvatarUrl }}" alt="Avatar" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                        @else
                            <span class="w-8 h-8 rounded-full bg-indigo-600 text-white text-xs font-bold flex items-center justify-center">{{ $inisial }}</span>
                        @endif
                        <div class="hidden sm:block leading-tight text-left">
                            <p class="text-xs font-semibold text-slate-800">{{ $user->nama_lengkap }}</p>
                            <p class="text-[10px] text-slate-500 capitalize">{{ $role }}</p>
                        </div>
                    </a>
                </div>
            @endif
        </header>

        <main class="p-4 sm:p-6 space-y-6 flex-1">
            @if (session('sukses'))
                <div class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-check mt-0.5"></i>
                    <span>{{ session('sukses') }}</span>
                </div>
            @endif

            @if (session('error') || $errors->any())
                <div class="bg-rose-50 text-rose-700 border border-rose-200 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <ul class="space-y-0.5 list-none">
                        @if (session('error'))
                            <li>{{ session('error') }}</li>
                        @endif
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('isi')
        </main>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const openBtn = document.getElementById('sidebar-open');
        const closeBtn = document.getElementById('sidebar-close');

        function toggleSidebar(open) {
            sidebar.classList.toggle('-translate-x-full', !open);
            backdrop.classList.toggle('hidden', !open);
        }

        openBtn?.addEventListener('click', () => toggleSidebar(true));
        closeBtn?.addEventListener('click', () => toggleSidebar(false));
        backdrop?.addEventListener('click', () => toggleSidebar(false));
    </script>
</body>
</html>
