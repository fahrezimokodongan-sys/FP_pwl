@extends('layout')
@section('judul', $verif ? 'Verifikasi Data' : 'Dashboard')
@section('isi')
@php
    $user = $authUser;
    $role = $user->role;
    $kata = preg_split('/\s+/', trim($user->nama_lengkap));
    $inisial = strtoupper(mb_substr($kata[0] ?? 'U', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
    $sapaanJam = match (true) {
        now()->hour < 11 => 'Selamat pagi',
        now()->hour < 15 => 'Selamat siang',
        now()->hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
    $subJudul = match ($role) {
        'surveyor' => 'Dashboard ini menampilkan survei yang Anda input.',
        'verifikator' => $verif ? 'Periksa kelengkapan data sebelum menyetujui atau menolak survei.' : 'Pantau seluruh survei yang masuk dari surveyor.',
        default => 'Mode lihat saja — seluruh ringkasan survei ditampilkan di sini.',
    };
@endphp

{{-- Banner Sapaan + Profil --}}
<div class="kartu p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4 bg-gradient-to-r from-indigo-950 via-indigo-900 to-indigo-800 text-white border-0">
    <div class="flex items-center gap-4 min-w-0">
        <a href="{{ url('/profil') }}" class="shrink-0 group relative">
            @if (!empty($authAvatarUrl))
                <img src="{{ $authAvatarUrl }}" alt="{{ $user->nama_lengkap }}" class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover border-2 border-indigo-300/60 shadow-md">
            @else
                <span class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-indigo-600 text-white text-xl font-bold flex items-center justify-center border-2 border-indigo-300/40 shadow-md">{{ $inisial }}</span>
            @endif
            <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-white text-indigo-700 text-[10px] flex items-center justify-center shadow opacity-90 group-hover:opacity-100">
                <i class="fa-solid fa-pen"></i>
            </span>
        </a>
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg sm:text-xl font-bold truncate">{{ $sapaanJam }}, {{ $user->nama_lengkap }}!</h2>
                <span class="text-[10px] font-semibold uppercase tracking-wide px-2.5 py-0.5 rounded-full bg-white/15 border border-white/25 text-indigo-50">{{ $role }}</span>
            </div>
            <p class="text-xs sm:text-sm text-indigo-200 mt-1">{{ $subJudul }}</p>
        </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
        @if ($role === 'surveyor')
            <a href="{{ url('/survei') }}" class="inline-flex items-center gap-2 bg-white hover:bg-indigo-50 text-indigo-900 font-semibold text-xs sm:text-sm px-4 py-2.5 rounded-xl transition-colors shadow-sm">
                <i class="fa-solid fa-plus"></i>
                <span>Input Survei Baru</span>
            </a>
        @elseif ($role === 'verifikator' && !$verif)
            <a href="{{ url('/verifikasi') }}" class="inline-flex items-center gap-2 bg-amber-400 hover:bg-amber-300 text-indigo-950 font-semibold text-xs sm:text-sm px-4 py-2.5 rounded-xl transition-colors shadow-sm">
                <i class="fa-solid fa-check-double"></i>
                <span>Buka Verifikasi ({{ $stats['menunggu'] }})</span>
            </a>
        @endif
        <a href="{{ url('/profil') }}" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 text-white border border-white/20 font-medium text-xs sm:text-sm px-3.5 py-2.5 rounded-xl transition-colors">
            <i class="fa-solid fa-user-gear"></i>
            <span class="hidden sm:inline">Profil</span>
        </a>
    </div>
</div>

{{-- Peringatan Survei Ditolak (Khusus Surveyor) --}}
@if ($role === 'surveyor' && $rejectedList->count() > 0 && !$verif)
    <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:p-5 space-y-3">
        <div class="flex items-center gap-2.5 text-rose-800">
            <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </span>
            <div>
                <p class="font-semibold text-sm">Ada {{ $rejectedList->count() }} survei yang ditolak oleh verifikator</p>
                <p class="text-xs text-rose-600">Silakan cek keterangan alasan di bawah ini:</p>
            </div>
        </div>
        <div class="space-y-2">
            @foreach ($rejectedList->take(5) as $rej)
                <div class="flex flex-wrap items-start justify-between gap-2 bg-white border border-rose-200/80 hover:border-rose-300 rounded-xl p-3 text-xs transition-colors">
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-800">{{ $rej->kepala_keluarga }} <span class="font-normal text-slate-500">({{ $rej->no_kk }})</span></p>
                        <p class="text-rose-700 mt-0.5">
                            <i class="fa-regular fa-comment-dots mr-1"></i>
                            {{ $rej->catatan_verifikasi ?: 'Tidak ada catatan tambahan.' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ url('/survei/'.$rej->id_survei.'/edit') }}" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold whitespace-nowrap transition-colors">
                            <i class="fa-solid fa-pen-to-square mr-1"></i>Edit &amp; Ajukan Ulang
                        </a>
                        <a href="{{ url('/survei/'.$rej->id_survei) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold whitespace-nowrap transition-colors">
                            Detail
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Kartu Statistik --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
    @foreach ([
        [$role === 'surveyor' ? 'KK Disurvei' : 'Total KK', $stats['total_kk'], 'fa-users', 'bg-blue-50 text-blue-600'],
        ['Total Survei', $stats['total_survei'], 'fa-file-signature', 'bg-indigo-50 text-indigo-600'],
        ['Menunggu', $stats['menunggu'], 'fa-hourglass-half', 'bg-amber-50 text-amber-600'],
        ['Disetujui', $stats['disetujui'], 'fa-circle-check', 'bg-emerald-50 text-emerald-600'],
        ['Ditolak', $stats['ditolak'], 'fa-circle-xmark', 'bg-rose-50 text-rose-600'],
    ] as [$label, $angka, $ikon, $warna])
        <div class="kartu p-4 sm:p-5 flex justify-between items-center gap-2">
            <div>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ $label }}</p>
                <p class="text-xl sm:text-2xl font-bold mt-0.5">{{ $angka }}</p>
            </div>
            <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl flex items-center justify-center text-lg shrink-0 {{ $warna }}">
                <i class="fa-solid {{ $ikon }}"></i>
            </span>
        </div>
    @endforeach
</div>

{{-- Distribusi Desil --}}
@if (!$verif)
    <div class="kartu p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-semibold text-sm flex items-center gap-2">
                <i class="fa-solid fa-chart-simple text-indigo-600"></i>
                <span>Distribusi Kelompok Desil</span>
            </h3>
            <span class="text-xs text-slate-500">Berdasarkan {{ $stats['total_survei'] }} survei</span>
        </div>
        <div class="grid sm:grid-cols-3 gap-3">
            @foreach ($rekapDesil as $rd)
                <div class="bg-slate-50 border border-slate-100 rounded-xl p-3.5 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-700">{{ $rd->kelompok_desil }}</span>
                        <span class="font-bold text-indigo-700">{{ $rd->jumlah }} <span class="text-slate-400 font-normal">({{ $rd->persen }}%)</span></span>
                    </div>
                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-600 rounded-full transition-all" style="width: {{ $rd->persen }}%"></div>
                    </div>
                    <p class="text-[11px] text-slate-500">{{ $rd->keterangan }} · Skor {{ $rd->skor_min }}–{{ $rd->skor_maks }}</p>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Tabel Data Survei + Filter --}}
<div class="kartu overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="font-semibold">{{ $verif ? 'Antrean & Riwayat Verifikasi' : 'Daftar Survei' }}</h3>
            <p class="text-xs text-slate-500 mt-0.5">Menampilkan {{ $data->count() }} data survei.</p>
        </div>

        <form method="GET" action="{{ url($verif ? '/verifikasi' : '/') }}" class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400"><i class="fa-solid fa-magnifying-glass text-xs"></i></span>
                <input name="q" value="{{ $filterQ }}" placeholder="Cari KK / Nama / Alamat"
                    class="pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs w-48 sm:w-56 focus:outline-none focus:border-indigo-500">
            </div>

            <select name="status" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                <option value="semua" @selected($filterStatus === '' || $filterStatus === 'semua')>Semua Status</option>
                <option value="menunggu" @selected($filterStatus === 'menunggu')>Menunggu</option>
                <option value="disetujui" @selected($filterStatus === 'disetujui')>Disetujui</option>
                <option value="ditolak" @selected($filterStatus === 'ditolak')>Ditolak</option>
            </select>

            <select name="desil" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                <option value="">Semua Desil</option>
                @foreach ($rentangDesil as $rd)
                    <option value="{{ $rd->kelompok_desil }}" @selected($filterDesil === $rd->kelompok_desil)>{{ $rd->kelompok_desil }}</option>
                @endforeach
            </select>

            <button class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-semibold transition-colors">
                Filter
            </button>

            @if ($filterQ !== '' || $filterDesil !== '' || ($verif ? $filterStatus !== 'menunggu' : $filterStatus !== ''))
                <a href="{{ url($verif ? '/verifikasi' : '/') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-medium transition-colors">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs border-b border-slate-200">
                <tr>
                    <th class="py-3 px-4 w-10">#</th>
                    <th class="py-3 px-4 whitespace-nowrap">No. KK</th>
                    <th class="py-3 px-4">Kepala Keluarga</th>
                    <th class="py-3 px-4 text-center">Skor</th>
                    <th class="py-3 px-4 whitespace-nowrap">Desil</th>
                    <th class="py-3 px-4 text-center">Tanggungan</th>
                    @if ($role !== 'surveyor')
                        <th class="py-3 px-4 whitespace-nowrap">Surveyor</th>
                    @endif
                    <th class="py-3 px-4">Status &amp; Keterangan</th>
                    <th class="py-3 px-4 whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($data as $idx => $d)
                    @php
                        $badgeStatus = [
                            'menunggu' => 'bg-amber-100 text-amber-700',
                            'disetujui' => 'bg-emerald-100 text-emerald-700',
                            'ditolak' => 'bg-rose-100 text-rose-700',
                        ][$d->status_verifikasi] ?? 'bg-slate-100 text-slate-600';
                    @endphp
                    <tr class="hover:bg-slate-50/80 align-top">
                        <td class="py-3.5 px-4 text-xs text-slate-400 font-medium">{{ $idx + 1 }}</td>
                        <td class="py-3.5 px-4 text-xs text-slate-600 font-mono whitespace-nowrap">{{ $d->no_kk }}</td>
                        <td class="py-3.5 px-4">
                            <p class="font-semibold text-slate-800 whitespace-nowrap">{{ $d->kepala_keluarga }}</p>
                            <p class="text-[11px] text-slate-500">{{ \Carbon\Carbon::parse($d->tanggal_survei)->locale('id')->translatedFormat('d M Y H:i') }}</p>
                        </td>
                        <td class="py-3.5 px-4 text-center font-bold text-slate-800">{{ $d->total_skor ?? '-' }}</td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-full text-xs font-semibold">{{ $d->kelompok_desil ?? '-' }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-center">{{ $d->jumlah_tanggungan ?? 0 }}</td>
                        @if ($role !== 'surveyor')
                            <td class="py-3.5 px-4 text-xs text-slate-600 whitespace-nowrap">{{ $d->nama_surveyor ?? '-' }}</td>
                        @endif
                        <td class="py-3.5 px-4 min-w-[200px]">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeStatus }}">
                                {{ ucfirst($d->status_verifikasi) }}
                            </span>
                            @if ($d->status_verifikasi === 'ditolak' && !empty($d->catatan_verifikasi))
                                <p class="mt-1.5 text-xs text-rose-700 bg-rose-50 border border-rose-200/80 rounded-lg px-2.5 py-1.5">
                                    <i class="fa-regular fa-comment-dots mr-1"></i>{{ $d->catatan_verifikasi }}
                                </p>
                            @elseif ($d->status_verifikasi === 'disetujui' && !empty($d->catatan_verifikasi))
                                <p class="mt-1.5 text-xs text-emerald-700 bg-emerald-50 border border-emerald-200/80 rounded-lg px-2.5 py-1.5">
                                    <i class="fa-regular fa-note-sticky mr-1"></i>{{ $d->catatan_verifikasi }}
                                </p>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex flex-col gap-2">
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ url('/survei/'.$d->id_survei) }}" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 text-xs font-semibold transition-colors w-fit">
                                        <i class="fa-regular fa-eye"></i>
                                        <span>Detail</span>
                                    </a>
                                    @if ($role === 'surveyor' && $d->status_verifikasi === 'ditolak')
                                        <a href="{{ url('/survei/'.$d->id_survei.'/edit') }}" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition-colors w-fit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                            <span>Edit</span>
                                        </a>
                                    @endif
                                </div>

                                @if ($verif && $role === 'verifikator' && $d->status_verifikasi === 'menunggu')
                                    <form method="POST" action="{{ url('verifikasi/'.$d->id_survei) }}" class="form-verifikasi flex items-center gap-1.5">
                                        @csrf
                                        <input name="catatan" placeholder="Alasan wajib jika ditolak" class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs w-44 focus:outline-none focus:border-indigo-500">
                                        <button name="status" value="disetujui" title="Setujui" class="bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg px-2.5 py-1.5 text-xs transition-colors">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                        <button name="status" value="ditolak" title="Tolak" class="btn-tolak bg-rose-600 hover:bg-rose-700 text-white rounded-lg px-2.5 py-1.5 text-xs transition-colors">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $role !== 'surveyor' ? 9 : 8 }}" class="p-8 text-center text-slate-500 text-sm">
                            <i class="fa-regular fa-folder-open text-2xl text-slate-300 mb-2 block"></i>
                            Belum ada data survei yang sesuai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($verif && $role === 'verifikator')
    <script>
        document.querySelectorAll('.form-verifikasi').forEach(form => {
            form.addEventListener('submit', (e) => {
                const status = e.submitter?.value;
                const catatan = form.querySelector('input[name="catatan"]').value.trim();
                if (status === 'ditolak' && catatan === '') {
                    e.preventDefault();
                    alert('Keterangan alasan wajib diisi sebelum menolak survei.');
                    form.querySelector('input[name="catatan"]').focus();
                } else if (status === 'ditolak' && !confirm('Yakin menolak survei ini dengan alasan tersebut?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
@endif
@endsection
