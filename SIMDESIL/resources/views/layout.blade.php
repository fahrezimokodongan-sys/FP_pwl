<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIMDESIL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .kartu { background:#fff; border:1px solid #e2e8f0; border-radius:1rem; box-shadow:0 1px 2px #0000000d; }
        .isian { width:100%; padding:.625rem .75rem; background:#f8fafc; border:1px solid #e2e8f0; border-radius:.75rem; font-size:.875rem; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen md:flex">
    <aside class="md:w-64 shrink-0 bg-indigo-950 text-indigo-200">
        <div class="px-6 py-5 flex items-center gap-3 border-b border-indigo-900">
            <span class="w-10 h-10 bg-indigo-600 text-white rounded-xl flex items-center justify-center"><i class="fa-solid fa-house-chimney-user"></i></span>
            <div>
                <p class="font-bold text-white text-lg">SIMDESIL</p>
                <p class="text-[11px]">Manajemen Desil Lapangan</p>
            </div>
        </div>
        <nav class="p-4 space-y-1.5 text-sm font-medium">
            @foreach ([['/', 'fa-chart-pie', 'Dashboard'], ['survei', 'fa-clipboard-list', 'Form Survei Keluarga'], ['verifikasi', 'fa-check-double', 'Verifikasi Data']] as [$url, $ikon, $nama])
            <a href="{{ url($url) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->is($url) ? 'bg-indigo-600 text-white' : 'hover:bg-indigo-900' }}">
                <i class="fa-solid {{ $ikon }} w-5 text-center"></i> {{ $nama }}
                @if ($url == 'verifikasi')
                <span class="ml-auto bg-amber-500 text-indigo-950 text-xs font-bold px-2 rounded-full">{{ DB::table('survei_keluarga')->where('status_verifikasi', 'menunggu')->count() }}</span>
                @endif
            </a>
            @endforeach
        </nav>
    </aside>
    <div class="flex-1 min-w-0">
        <header class="bg-white border-b px-6 py-4 flex justify-between items-center gap-3">
            <h1 class="text-xl font-bold">@yield('judul')</h1>
            <span class="text-xs bg-slate-100 px-3 py-1.5 rounded-full"><i class="fa-regular fa-calendar"></i> {{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
        </header>
        <main class="p-6 space-y-6">
            @if (session('sukses'))
            <p class="bg-emerald-50 text-emerald-700 border border-emerald-200 p-3 rounded-xl text-sm">{{ session('sukses') }}</p>
            @endif
            @foreach ($errors->all() as $e)
            <p class="bg-rose-50 text-rose-700 border border-rose-200 p-3 rounded-xl text-sm">{{ $e }}</p>
            @endforeach
            @yield('isi')
        </main>
    </div>
</body>
</html>