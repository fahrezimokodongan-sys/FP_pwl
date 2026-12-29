@extends('layout')
@section('judul', $verif ? 'Verifikasi Data' : 'Dashboard')
@section('isi')
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ([
        ['Total Kartu Keluarga', $totalKK, 'fa-users', 'bg-blue-50 text-blue-600'],
        ['Total Survei', $data->count(), 'fa-file-signature', 'bg-indigo-50 text-indigo-600'],
        ['Menunggu Verifikasi', $data->where('status_verifikasi', 'menunggu')->count(), 'fa-hourglass-half', 'bg-amber-50 text-amber-600'],
        ['Disetujui', $data->where('status_verifikasi', 'disetujui')->count(), 'fa-circle-check', 'bg-emerald-50 text-emerald-600'],
    ] as [$label, $angka, $ikon, $warna])
    <div class="kartu p-5 flex justify-between items-center">
        <div>
            <p class="text-xs text-slate-500">{{ $label }}</p>
            <p class="text-2xl font-bold">{{ $angka }}</p>
        </div>
        <span class="w-12 h-12 rounded-xl flex items-center justify-center text-xl {{ $warna }}"><i class="fa-solid {{ $ikon }}"></i></span>
    </div>
    @endforeach
</div>

<div class="kartu overflow-x-auto">
    <h3 class="px-6 py-4 font-semibold">{{ $verif ? 'Antrean Verifikasi' : 'Survei Terbaru' }}</h3>
    <table class="w-full text-sm text-left whitespace-nowrap">
        <tr class="bg-slate-50 text-slate-500 text-xs border-y">
            <th class="py-3 px-6">No. KK</th><th class="px-4">Kepala Keluarga</th><th class="px-4">Skor</th>
            <th class="px-4">Desil</th><th class="px-4">Tanggungan</th><th class="px-4">Status</th>
            @if ($verif) <th class="px-4">Aksi</th> @endif
        </tr>
        @forelse ($data as $d)
        <tr class="border-t hover:bg-slate-50">
            <td class="py-3 px-6 text-slate-500">{{ $d->no_kk }}</td>
            <td class="px-4 font-medium">{{ $d->kepala_keluarga }}</td>
            <td class="px-4 font-bold">{{ $d->total_skor }}</td>
            <td class="px-4"><span class="bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-full text-xs font-semibold">{{ $d->kelompok_desil }}</span></td>
            <td class="px-4">{{ $d->jumlah_tanggungan }}</td>
            <td class="px-4"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ ['menunggu' => 'bg-amber-100 text-amber-700', 'disetujui' => 'bg-emerald-100 text-emerald-700', 'ditolak' => 'bg-rose-100 text-rose-700'][$d->status_verifikasi] }}">{{ ucfirst($d->status_verifikasi) }}</span></td>
            @if ($verif)
            <td class="px-4">
                @if ($d->status_verifikasi == 'menunggu')
                <form method="POST" action="{{ url('verifikasi/'.$d->id_survei) }}" class="flex gap-1.5">
                    @csrf
                    <input name="catatan" placeholder="Catatan jika ditolak" class="isian">
                    <button name="status" value="disetujui" title="Setujui" class="bg-emerald-600 text-white rounded-lg px-3"><i class="fa-solid fa-check"></i></button>
                    <button name="status" value="ditolak" title="Tolak" class="bg-rose-600 text-white rounded-lg px-3"><i class="fa-solid fa-xmark"></i></button>
                </form>
                @endif
            </td>
            @endif
        </tr>
        @empty
        <tr><td colspan="7" class="p-6 text-slate-500">Belum ada survei.</td></tr>
        @endforelse
    </table>
</div>
@endsection