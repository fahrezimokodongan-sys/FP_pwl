@extends('layout')
@section('judul', 'Detail Survei #' . $survei->id_survei)
@section('isi')
@php
    $role = $authUser->role;
    $badgeStatus = [
        'menunggu' => 'bg-amber-100 text-amber-700 border-amber-200',
        'disetujui' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        'ditolak' => 'bg-rose-100 text-rose-700 border-rose-200',
    ][$survei->status_verifikasi] ?? 'bg-slate-100 text-slate-600 border-slate-200';
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <a href="{{ url($role === 'verifikator' ? '/verifikasi' : '/') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-indigo-700 transition-colors">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Kembali</span>
    </a>
    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border {{ $badgeStatus }}">
        {{ ucfirst($survei->status_verifikasi) }}
    </span>
</div>

{{-- Banner Alasan Penolakan --}}
@if ($survei->status_verifikasi === 'ditolak')
    <div class="bg-rose-50 border border-rose-200 rounded-2xl p-5 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-start gap-3">
            <span class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 text-lg">
                <i class="fa-solid fa-circle-xmark"></i>
            </span>
            <div>
                <p class="font-bold text-rose-900 text-sm">Survei Ditolak — Alasan Penolakan</p>
                <p class="text-sm text-rose-800 mt-1">{{ $survei->catatan_verifikasi ?: 'Tidak ada catatan alasan dari verifikator.' }}</p>
                <p class="text-xs text-rose-600 mt-2">
                    Diverifikasi oleh <b>{{ $survei->nama_verifikator ?? '-' }}</b>
                    @if ($survei->tanggal_verifikasi)
                        pada {{ \Carbon\Carbon::parse($survei->tanggal_verifikasi)->locale('id')->translatedFormat('d F Y H:i') }}
                    @endif
                </p>
            </div>
        </div>
        @if ($role === 'surveyor' && (int) $survei->id_surveyor === (int) $authUser->id_user)
            <a href="{{ url('/survei/'.$survei->id_survei.'/edit') }}" class="inline-flex items-center gap-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs sm:text-sm px-4 py-2.5 rounded-xl transition-colors shadow-sm shrink-0">
                <i class="fa-solid fa-pen-to-square"></i>
                <span>Edit &amp; Ajukan Ulang</span>
            </a>
        @endif
    </div>
@elseif ($survei->status_verifikasi === 'disetujui')
    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 flex items-start gap-3">
        <span class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 text-lg">
            <i class="fa-solid fa-circle-check"></i>
        </span>
        <div>
            <p class="font-bold text-emerald-900 text-sm">Survei Disetujui</p>
            @if ($survei->catatan_verifikasi)
                <p class="text-sm text-emerald-800 mt-1">{{ $survei->catatan_verifikasi }}</p>
            @endif
            <p class="text-xs text-emerald-700 mt-1">
                Diverifikasi oleh <b>{{ $survei->nama_verifikator ?? '-' }}</b>
                @if ($survei->tanggal_verifikasi)
                    pada {{ \Carbon\Carbon::parse($survei->tanggal_verifikasi)->locale('id')->translatedFormat('d F Y H:i') }}
                @endif
            </p>
        </div>
    </div>
@endif

{{-- Ringkasan Hasil --}}
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="kartu p-5">
        <p class="text-xs text-slate-500">Total Skor</p>
        <p class="text-3xl font-bold text-indigo-700 mt-1">{{ $survei->total_skor ?? '-' }}</p>
    </div>
    <div class="kartu p-5">
        <p class="text-xs text-slate-500">Kelompok Desil</p>
        <p class="text-xl font-bold text-slate-800 mt-1">{{ $survei->kelompok_desil ?? '-' }}</p>
        <p class="text-xs text-slate-500 mt-0.5">{{ $survei->keterangan ?? '' }}</p>
    </div>
    <div class="kartu p-5">
        <p class="text-xs text-slate-500">Anggota Keluarga</p>
        <p class="text-3xl font-bold text-slate-800 mt-1">{{ $survei->jumlah_anggota }}</p>
    </div>
    <div class="kartu p-5">
        <p class="text-xs text-slate-500">Jumlah Tanggungan</p>
        <p class="text-3xl font-bold text-slate-800 mt-1">{{ $survei->jumlah_tanggungan ?? 0 }}</p>
    </div>
</div>

{{-- Data KK & Metadata --}}
<div class="kartu p-6 grid md:grid-cols-2 gap-6">
    <div class="space-y-3">
        <h3 class="font-semibold text-sm flex items-center gap-2 text-indigo-900">
            <i class="fa-solid fa-address-card text-indigo-600"></i>
            <span>Data Kartu Keluarga</span>
        </h3>
        <dl class="text-sm space-y-2">
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">No. KK</dt>
                <dd class="font-mono font-semibold">{{ $survei->no_kk }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Kepala Keluarga</dt>
                <dd class="font-semibold">{{ $survei->kepala_keluarga }}</dd>
            </div>
            <div>
                <dt class="text-slate-500 mb-1">Alamat Lengkap</dt>
                <dd class="text-slate-800 bg-slate-50 rounded-xl p-3 text-xs">{{ $survei->alamat_lengkap }}</dd>
            </div>
        </dl>
    </div>

    <div class="space-y-3">
        <h3 class="font-semibold text-sm flex items-center gap-2 text-indigo-900">
            <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i>
            <span>Informasi Penginputan</span>
        </h3>
        <dl class="text-sm space-y-2">
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Surveyor</dt>
                <dd class="font-semibold">{{ $survei->nama_surveyor ?? '-' }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Tanggal Survei</dt>
                <dd>{{ \Carbon\Carbon::parse($survei->tanggal_survei)->locale('id')->translatedFormat('d F Y H:i') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Verifikator</dt>
                <dd class="font-semibold">{{ $survei->nama_verifikator ?? 'Belum diverifikasi' }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Tanggal Verifikasi</dt>
                <dd>{{ $survei->tanggal_verifikasi ? \Carbon\Carbon::parse($survei->tanggal_verifikasi)->locale('id')->translatedFormat('d F Y H:i') : '-' }}</dd>
            </div>
        </dl>
    </div>
</div>

{{-- Anggota Keluarga --}}
<div class="kartu overflow-hidden">
    <h3 class="px-6 py-4 font-semibold text-sm border-b border-slate-100 flex items-center gap-2">
        <i class="fa-solid fa-people-roof text-indigo-600"></i>
        <span>Daftar Anggota Keluarga ({{ $anggota->count() }})</span>
    </h3>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-3 px-4">#</th>
                    <th class="py-3 px-4">NIK</th>
                    <th class="py-3 px-4">Nama</th>
                    <th class="py-3 px-4">Hubungan</th>
                    <th class="py-3 px-4">JK</th>
                    <th class="py-3 px-4">Tanggal Lahir</th>
                    <th class="py-3 px-4">Tanggungan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($anggota as $i => $a)
                    <tr>
                        <td class="py-3 px-4 text-xs text-slate-400">{{ $i + 1 }}</td>
                        <td class="py-3 px-4 font-mono text-xs text-slate-600">{{ $a->nik }}</td>
                        <td class="py-3 px-4 font-semibold text-slate-800">{{ $a->nama_anggota }}</td>
                        <td class="py-3 px-4">
                            <span class="text-xs px-2.5 py-0.5 rounded-full font-medium {{ $a->hubungan_keluarga === 'Kepala Keluarga' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-700' }}">
                                {{ $a->hubungan_keluarga }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-xs">{{ $a->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                        <td class="py-3 px-4 text-xs">{{ \Carbon\Carbon::parse($a->tanggal_lahir)->locale('id')->translatedFormat('d M Y') }}</td>
                        <td class="py-3 px-4 text-xs">
                            @if ($a->is_tanggungan)
                                <span class="bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full font-semibold">Ya</span>
                            @else
                                <span class="text-slate-400">Tidak</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Jawaban Kriteria --}}
<div class="kartu overflow-hidden">
    <h3 class="px-6 py-4 font-semibold text-sm border-b border-slate-100 flex items-center gap-2">
        <i class="fa-solid fa-list-check text-indigo-600"></i>
        <span>Rincian Jawaban Kriteria ({{ $jawaban->count() }})</span>
    </h3>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-3 px-4">#</th>
                    <th class="py-3 px-4">Kategori</th>
                    <th class="py-3 px-4">Kriteria</th>
                    <th class="py-3 px-4">Jawaban Dipilih</th>
                    <th class="py-3 px-4 text-right">Skor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($jawaban as $i => $j)
                    <tr>
                        <td class="py-3 px-4 text-xs text-slate-400">{{ $i + 1 }}</td>
                        <td class="py-3 px-4 text-xs text-slate-500">{{ $j->kategori_kriteria }}</td>
                        <td class="py-3 px-4 font-medium text-slate-800">{{ $j->nama_kriteria }}</td>
                        <td class="py-3 px-4 text-slate-700">{{ $j->deskripsi_opsi }}</td>
                        <td class="py-3 px-4 text-right font-bold text-indigo-700">{{ $j->skor_saat_survei }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Panel Keputusan Verifikator --}}
@if ($role === 'verifikator' && $survei->status_verifikasi === 'menunggu')
    <div class="kartu p-6 space-y-4 border-indigo-200 bg-indigo-50/30">
        <h3 class="font-semibold text-sm flex items-center gap-2 text-indigo-900">
            <i class="fa-solid fa-gavel text-indigo-600"></i>
            <span>Keputusan Verifikasi</span>
        </h3>
        <form id="form-detail-verif" method="POST" action="{{ url('/verifikasi/'.$survei->id_survei) }}" class="space-y-3">
            @csrf
            <div>
                <label for="catatan" class="block text-xs font-medium text-slate-600 mb-1">Catatan Verifikasi <span class="text-rose-600">(wajib diisi jika ditolak)</span></label>
                <textarea id="catatan" name="catatan" rows="3" placeholder="Tuliskan catatan atau alasan penolakan yang jelas untuk surveyor..." class="isian"></textarea>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <button name="status" value="disetujui" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm px-5 py-2.5 rounded-xl transition-colors">
                    <i class="fa-solid fa-check"></i>
                    <span>Setujui Survei</span>
                </button>
                <button name="status" value="ditolak" class="inline-flex items-center gap-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-sm px-5 py-2.5 rounded-xl transition-colors">
                    <i class="fa-solid fa-xmark"></i>
                    <span>Tolak Survei</span>
                </button>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('form-detail-verif').addEventListener('submit', (e) => {
            const status = e.submitter?.value;
            const catatan = document.getElementById('catatan').value.trim();
            if (status === 'ditolak' && catatan === '') {
                e.preventDefault();
                alert('Keterangan alasan wajib diisi jika survei ditolak.');
                document.getElementById('catatan').focus();
            } else if (status === 'ditolak' && !confirm('Yakin menolak survei ini?')) {
                e.preventDefault();
            }
        });
    </script>
@endif
@endsection
