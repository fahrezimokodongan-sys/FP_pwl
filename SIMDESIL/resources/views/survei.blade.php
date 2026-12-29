@extends('layout')
@section('judul', 'Form Survei Keluarga')
@section('isi')
    @php $rentang = DB::table('rentang_desil')->orderBy('id_desil')->get(); @endphp
    <form id="form" method="POST" action="{{ url('survei') }}" class="grid lg:grid-cols-3 gap-6 items-start">
        @csrf
        <div class="lg:col-span-2 space-y-6 min-w-0">
            <div class="kartu p-6 space-y-3">
                <h3 class="font-semibold"><i class="fa-solid fa-address-card text-indigo-600 mr-2"></i>1. Data Kartu Keluarga
                </h3>
                <input name="no_kk" value="{{ old('no_kk') }}" placeholder="Nomor KK (16 digit)" maxlength="16" required
                    class="isian">
                <textarea name="alamat" placeholder="Alamat lengkap" required class="isian">{{ old('alamat') }}</textarea>
            </div>

            <div class="kartu p-6 space-y-3">
                <h3 class="font-semibold"><i class="fa-solid fa-people-roof text-indigo-600 mr-2"></i>2. Anggota Keluarga
                </h3>
                @for ($i = 0; $i < 8; $i++)
                    <div class="grid sm:grid-cols-3 gap-2 p-3 border rounded-xl">
                        <input name="anggota[{{ $i }}][nik]" value="{{ old("anggota.$i.nik") }}"
                            placeholder="NIK" maxlength="16" class="isian">
                        <input name="anggota[{{ $i }}][nama]" value="{{ old("anggota.$i.nama") }}"
                            placeholder="Nama" class="isian">
                        <input type="date" name="anggota[{{ $i }}][lahir]"
                            value="{{ old("anggota.$i.lahir") }}" class="isian">
                        <select name="anggota[{{ $i }}][jk]" class="isian">
                            @foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $v => $t)
                                <option value="{{ $v }}" @selected(old("anggota.$i.jk") == $v)>{{ $t }}
                                </option>
                            @endforeach
                        </select>
                        <select name="anggota[{{ $i }}][hubungan]" class="isian">
                            @foreach ($i == 0 ? ['Kepala Keluarga'] : ['Istri', 'Suami', 'Anak', 'Orang Tua', 'Lainnya'] as $h)
                                <option @selected(old("anggota.$i.hubungan") == $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                        @if ($i > 0)
                            <label class="text-sm p-2"><input type="checkbox" class="tanggungan"
                                    name="anggota[{{ $i }}][tanggungan]" @checked(old("anggota.$i.tanggungan"))>
                                Tanggungan</label>
                        @endif
                    </div>
                @endfor
            </div>

            <div class="kartu p-6 space-y-5">
                <h3 class="font-semibold"><i class="fa-solid fa-list-check text-indigo-600 mr-2"></i>3. Kriteria Sosial
                    Ekonomi</h3>
                @foreach ($kriteria as $k)
                    <div>
                        <p class="text-sm font-semibold mb-2">{{ $k->nama_kriteria }}</p>
                        <div class="grid sm:grid-cols-3 gap-2">
                            @foreach ($opsi[$k->id_kriteria] ?? [] as $o)
                                <label
                                    class="border rounded-xl p-3 flex gap-2 text-xs cursor-pointer hover:bg-indigo-50 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                                    <input type="radio" required name="jawaban[{{ $k->id_kriteria }}]"
                                        value="{{ $o->id_opsi }}" data-skor="{{ $o->nilai_skor }}"
                                        @checked(old("jawaban.$k->id_kriteria") == $o->id_opsi)>
                                    <span>{{ $o->deskripsi_opsi }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="kartu p-6 lg:sticky lg:top-4">
            <p class="text-sm text-slate-500">Perkiraan skor</p>
            <p id="skor" class="text-4xl font-bold text-indigo-700">0</p>
            <div class="my-4 text-xs bg-slate-50 rounded-xl p-3 space-y-2">
                @foreach ($rentang as $r)
                    <p class="flex justify-between"><span>{{ $r->skor_min }} -
                            {{ $r->skor_maks }}</span><b>{{ $r->kelompok_desil }}</b></p>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 mb-4">Sudah dikurangi 15 per tanggungan. Hasil resmi dihitung database.</p>
            <button class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 rounded-xl"><i
                    class="fa-solid fa-paper-plane mr-2"></i>Kirim Survei</button>
        </div>
    </form>
    <script>
        function hitung() {
            let total = 0;
            document.querySelectorAll('#form input[type=radio]:checked').forEach(r => total += Number(r.dataset.skor));
            let t = document.querySelectorAll('.tanggungan:checked').length;
            if (total > 0) total = Math.max(total - t * 15, {{ $rentang->min('skor_min') ?? 0 }});
            document.getElementById('skor').textContent = total;
        }
        document.getElementById('form').addEventListener('change', hitung);
        hitung();
    </script>
@endsection
