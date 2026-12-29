@extends('layout')
@php
    $isEdit = !empty($editMode);
@endphp
@section('judul', $isEdit ? 'Edit Survei #' . $survei->id_survei : 'Form Survei Keluarga')
@section('isi')
    @php
        $rentang = DB::table('rentang_desil')->orderBy('id_desil')->get();
        $batasAnggota = 20;
        $oldAnggota = array_values(old('anggota', $isEdit ? ($anggotaAwal ?? []) : []));
        $jumlahAwal = max(5, min($batasAnggota, count($oldAnggota)));
        $totalKriteria = $kriteria->count();
        $nilaiNoKK = old('no_kk', $isEdit ? $survei->no_kk : '');
        $nilaiAlamat = old('alamat', $isEdit ? $survei->alamat_lengkap : '');
        $nilaiJawaban = old('jawaban', $isEdit ? ($jawabanAwal ?? []) : []);
    @endphp

    @if ($isEdit)
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:p-5 flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
                <div>
                    <p class="text-sm font-bold text-rose-900">Mode Revisi — Catatan Penolakan Verifikator</p>
                    <p class="text-sm text-rose-800 mt-0.5">{{ $survei->catatan_verifikasi ?: 'Tidak ada catatan tambahan.' }}</p>
                    <p class="text-xs text-rose-600 mt-1">Setelah disimpan, status survei otomatis kembali ke <b>Menunggu</b> untuk diverifikasi ulang.</p>
                </div>
            </div>
            <a href="{{ url('/survei/'.$survei->id_survei) }}" class="text-xs font-semibold text-rose-700 hover:underline whitespace-nowrap">
                <i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke Detail
            </a>
        </div>
    @endif

    <form id="form" method="POST" action="{{ $isEdit ? url('survei/'.$survei->id_survei) : url('survei') }}" class="grid lg:grid-cols-3 gap-6 items-start">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <div class="lg:col-span-2 space-y-6 min-w-0">
            {{-- 1. Data Kartu Keluarga --}}
            <div class="kartu p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-semibold flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 text-xs font-bold flex items-center justify-center">1</span>
                        <span><i class="fa-solid fa-address-card text-indigo-600 mr-1.5"></i>Data Kartu Keluarga</span>
                    </h3>
                    <span class="text-xs text-rose-600 font-medium">* Wajib</span>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="no_kk" class="text-xs font-medium text-slate-600">Nomor KK (16 digit) <span class="text-rose-500">*</span></label>
                        <span id="counter-kk" class="text-[11px] font-medium text-slate-400">0/16</span>
                    </div>
                    <input id="no_kk" name="no_kk" value="{{ $nilaiNoKK }}" placeholder="Contoh: 3201012345670001"
                        maxlength="16" inputmode="numeric" pattern="[0-9]{16}" required @readonly($isEdit)
                        class="isian digit-only {{ $isEdit ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : '' }} @error('no_kk') border-rose-400 bg-rose-50/40 @enderror">
                    @if ($isEdit)
                        <p class="text-[11px] text-slate-500 mt-1"><i class="fa-solid fa-lock mr-1"></i>Nomor KK tidak diubah saat revisi survei.</p>
                    @endif
                    @error('no_kk')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="alamat" class="block text-xs font-medium text-slate-600 mb-1">Alamat Lengkap <span class="text-rose-500">*</span></label>
                    <textarea id="alamat" name="alamat" rows="2" placeholder="Jalan, RT/RW, Dusun, Desa/Kelurahan" required
                        class="isian @error('alamat') border-rose-400 bg-rose-50/40 @enderror">{{ $nilaiAlamat }}</textarea>
                    @error('alamat')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- 2. Anggota Keluarga --}}
            <div class="kartu p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-semibold flex items-center gap-2">
                            <span class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 text-xs font-bold flex items-center justify-center">2</span>
                            <span><i class="fa-solid fa-people-roof text-indigo-600 mr-1.5"></i>Anggota Keluarga</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-1 ml-9">Kartu #1 wajib diisi (Kepala Keluarga). Kartu kosong selain #1 akan diabaikan otomatis.</p>
                    </div>
                    <span id="badge-slot" class="text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-1 rounded-full">
                        {{ $jumlahAwal }} / {{ $batasAnggota }} slot
                    </span>
                </div>

                <div id="daftar-anggota" class="space-y-3">
                    @for ($i = 0; $i < $jumlahAwal; $i++)
                        @php
                            $val = $oldAnggota[$i] ?? [];
                            $isKepala = $i === 0;
                        @endphp
                        <div class="anggota-card border {{ $isKepala ? 'border-indigo-200 bg-indigo-50/25' : 'border-slate-200 bg-white' }} rounded-2xl overflow-hidden transition-colors">
                            <div class="flex items-center justify-between gap-2 px-4 py-2.5 {{ $isKepala ? 'bg-indigo-50 border-b border-indigo-100' : 'bg-slate-50 border-b border-slate-100' }}">
                                <div class="flex items-center gap-2.5">
                                    <span class="anggota-nomor w-7 h-7 rounded-lg text-xs font-bold flex items-center justify-center {{ $isKepala ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-700' }}">
                                        #{{ $i + 1 }}
                                    </span>
                                    <span class="anggota-judul text-sm font-semibold {{ $isKepala ? 'text-indigo-900' : 'text-slate-700' }}">
                                        {{ $isKepala ? 'Kepala Keluarga' : 'Anggota Keluarga' }}
                                    </span>
                                    @if ($isKepala)
                                        <span class="text-[11px] font-semibold bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full">Wajib</span>
                                    @endif
                                </div>
                                @if (!$isKepala)
                                    <button type="button" class="btn-hapus text-xs font-medium text-rose-600 hover:text-rose-700 hover:bg-rose-50 px-2.5 py-1 rounded-lg transition-colors" title="Hapus kartu anggota">
                                        <i class="fa-regular fa-trash-can mr-1"></i>Hapus
                                    </button>
                                @endif
                            </div>

                            <div class="p-4 grid sm:grid-cols-3 gap-3">
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="text-[11px] font-medium text-slate-600">NIK (16 digit) @if ($isKepala)<span class="text-rose-500">*</span>@endif</label>
                                        <span class="counter-nik text-[10px] font-medium text-slate-400">0/16</span>
                                    </div>
                                    <input name="anggota[{{ $i }}][nik]" value="{{ $val['nik'] ?? '' }}"
                                        placeholder="16 digit NIK" maxlength="16" inputmode="numeric" pattern="[0-9]{16}"
                                        @if ($isKepala) required @endif
                                        class="isian input-nik digit-only @error("anggota.$i.nik") border-rose-400 bg-rose-50/40 @enderror">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Lengkap @if ($isKepala)<span class="text-rose-500">*</span>@endif</label>
                                    <input name="anggota[{{ $i }}][nama]" value="{{ $val['nama'] ?? '' }}"
                                        placeholder="Sesuai KTP / KK" maxlength="100"
                                        @if ($isKepala) required @endif
                                        class="isian @error("anggota.$i.nama") border-rose-400 bg-rose-50/40 @enderror">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Lahir @if ($isKepala)<span class="text-rose-500">*</span>@endif</label>
                                    <input type="date" name="anggota[{{ $i }}][lahir]" value="{{ $val['lahir'] ?? '' }}"
                                        @if ($isKepala) required @endif
                                        class="isian @error("anggota.$i.lahir") border-rose-400 bg-rose-50/40 @enderror">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis Kelamin</label>
                                    <select name="anggota[{{ $i }}][jk]" class="isian">
                                        @foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $v => $t)
                                            <option value="{{ $v }}" @selected(($val['jk'] ?? 'L') == $v)>{{ $t }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Hubungan Keluarga</label>
                                    <select name="anggota[{{ $i }}][hubungan]" class="isian">
                                        @foreach ($isKepala ? ['Kepala Keluarga'] : ['Istri', 'Suami', 'Anak', 'Orang Tua', 'Lainnya'] as $h)
                                            <option @selected(($val['hubungan'] ?? '') == $h)>{{ $h }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                @if (!$isKepala)
                                    <div class="flex items-end">
                                        <label class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-indigo-50/60 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50 text-sm transition-colors">
                                            <input type="checkbox" class="tanggungan accent-indigo-600 w-4 h-4"
                                                name="anggota[{{ $i }}][tanggungan]" @checked(!empty($val['tanggungan']))>
                                            <span class="text-xs font-medium text-slate-700">Masuk tanggungan</span>
                                        </label>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endfor
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                    <button type="button" id="btn-tambah-anggota"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-sm font-semibold transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>Tambah Anggota Keluarga</span>
                    </button>
                    <p id="info-slot" class="text-xs text-slate-500">
                        Menampilkan <b class="text-slate-700">{{ $jumlahAwal }}</b> dari maksimal <b>{{ $batasAnggota }}</b> anggota.
                    </p>
                </div>
            </div>

            {{-- 3. Kriteria Sosial Ekonomi --}}
            <div class="kartu p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-semibold flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 text-xs font-bold flex items-center justify-center">3</span>
                        <span><i class="fa-solid fa-list-check text-indigo-600 mr-1.5"></i>Kriteria Sosial Ekonomi</span>
                    </h3>
                    <span id="badge-kriteria" class="text-xs font-semibold bg-slate-100 text-slate-600 px-3 py-1 rounded-full">
                        0 / {{ $totalKriteria }} terjawab
                    </span>
                </div>

                <div class="space-y-4">
                    @foreach ($kriteria as $idx => $k)
                        <div class="kriteria-card border border-slate-200 rounded-2xl p-4 space-y-3 transition-colors" data-kriteria="{{ $k->id_kriteria }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="kriteria-nomor w-6 h-6 rounded-md bg-slate-100 text-slate-600 text-xs font-bold flex items-center justify-center shrink-0">
                                        {{ $idx + 1 }}
                                    </span>
                                    <p class="text-sm font-semibold text-slate-800">{{ $k->nama_kriteria }}</p>
                                </div>
                                <span class="kriteria-status hidden text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                                    <i class="fa-solid fa-check mr-1"></i>Terjawab
                                </span>
                            </div>

                            <div class="grid sm:grid-cols-3 gap-2">
                                @foreach ($opsi[$k->id_kriteria] ?? [] as $o)
                                    <label class="border border-slate-200 rounded-xl p-3 flex items-start gap-2 text-xs cursor-pointer hover:bg-indigo-50/70 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50 transition-colors">
                                        <input type="radio" required name="jawaban[{{ $k->id_kriteria }}]"
                                            value="{{ $o->id_opsi }}" data-skor="{{ $o->nilai_skor }}"
                                            class="mt-0.5 accent-indigo-600"
                                            @checked(($nilaiJawaban[$k->id_kriteria] ?? null) == $o->id_opsi)>
                                        <span>{{ $o->deskripsi_opsi }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Panel Estimasi --}}
        <div class="kartu p-6 lg:sticky lg:top-4 space-y-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Perkiraan Skor</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <p id="skor" class="text-4xl font-bold text-indigo-700">0</p>
                    <span id="estimasi-desil" class="text-xs font-semibold text-slate-500">Belum dihitung</span>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5">
                    <p id="ringkas-anggota" class="text-base font-bold text-slate-800">0</p>
                    <p class="text-[10px] text-slate-500">NIK terisi</p>
                </div>
                <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5">
                    <p id="ringkas-tanggungan" class="text-base font-bold text-slate-800">0</p>
                    <p class="text-[10px] text-slate-500">Tanggungan</p>
                </div>
                <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5">
                    <p id="ringkas-kriteria" class="text-base font-bold text-slate-800">0/{{ $totalKriteria }}</p>
                    <p class="text-[10px] text-slate-500">Kriteria</p>
                </div>
            </div>

            <div class="text-xs bg-slate-50 rounded-xl p-3 space-y-1.5 border border-slate-100">
                <p class="text-[11px] font-semibold text-slate-600 mb-2">Acuan Rentang Desil</p>
                @foreach ($rentang as $r)
                    <p class="rentang-item flex justify-between px-2 py-1 rounded-lg transition-colors"
                        data-min="{{ $r->skor_min }}" data-max="{{ $r->skor_maks }}" data-label="{{ $r->kelompok_desil }}">
                        <span class="text-slate-600">{{ $r->skor_min }} - {{ $r->skor_maks }}</span>
                        <b>{{ $r->kelompok_desil }}</b>
                    </p>
                @endforeach
            </div>

            <button class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 rounded-xl transition-colors">
                <i class="fa-solid fa-paper-plane mr-2"></i>{{ $isEdit ? 'Simpan & Ajukan Ulang' : 'Kirim Survei' }}
            </button>
        </div>
    </form>

    {{-- Template card anggota baru --}}
    <template id="template-anggota">
        <div class="anggota-card border border-slate-200 bg-white rounded-2xl overflow-hidden transition-colors">
            <div class="flex items-center justify-between gap-2 px-4 py-2.5 bg-slate-50 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span class="anggota-nomor w-7 h-7 rounded-lg text-xs font-bold flex items-center justify-center bg-slate-200 text-slate-700">#</span>
                    <span class="anggota-judul text-sm font-semibold text-slate-700">Anggota Keluarga</span>
                </div>
                <button type="button" class="btn-hapus text-xs font-medium text-rose-600 hover:text-rose-700 hover:bg-rose-50 px-2.5 py-1 rounded-lg transition-colors" title="Hapus kartu anggota">
                    <i class="fa-regular fa-trash-can mr-1"></i>Hapus
                </button>
            </div>

            <div class="p-4 grid sm:grid-cols-3 gap-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[11px] font-medium text-slate-600">NIK (16 digit)</label>
                        <span class="counter-nik text-[10px] font-medium text-slate-400">0/16</span>
                    </div>
                    <input data-field="nik" placeholder="16 digit NIK" maxlength="16" inputmode="numeric" pattern="[0-9]{16}"
                        class="isian input-nik digit-only">
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Lengkap</label>
                    <input data-field="nama" placeholder="Sesuai KTP / KK" maxlength="100" class="isian">
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Lahir</label>
                    <input type="date" data-field="lahir" class="isian">
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis Kelamin</label>
                    <select data-field="jk" class="isian">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Hubungan Keluarga</label>
                    <select data-field="hubungan" class="isian">
                        <option>Istri</option>
                        <option>Suami</option>
                        <option>Anak</option>
                        <option>Orang Tua</option>
                        <option>Lainnya</option>
                    </select>
                </div>

                <div class="flex items-end">
                    <label class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-indigo-50/60 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50 text-sm transition-colors">
                        <input type="checkbox" class="tanggungan accent-indigo-600 w-4 h-4" data-field="tanggungan">
                        <span class="text-xs font-medium text-slate-700">Masuk tanggungan</span>
                    </label>
                </div>
            </div>
        </div>
    </template>

    <script>
        const BATAS_ANGGOTA = {{ $batasAnggota }};
        const TOTAL_KRITERIA = {{ $totalKriteria }};
        const SKOR_MIN = {{ $rentang->min('skor_min') ?? 0 }};

        const form = document.getElementById('form');
        const daftarAnggota = document.getElementById('daftar-anggota');
        const btnTambah = document.getElementById('btn-tambah-anggota');
        const templateAnggota = document.getElementById('template-anggota');
        const badgeSlot = document.getElementById('badge-slot');
        const infoSlot = document.getElementById('info-slot');
        const inputKK = document.getElementById('no_kk');
        const counterKK = document.getElementById('counter-kk');

        function updateCounterDigit(input, counterEl) {
            const len = (input.value || '').length;
            counterEl.textContent = `${len}/16`;
            counterEl.classList.toggle('text-emerald-600', len === 16);
            counterEl.classList.toggle('text-slate-400', len !== 16);
        }

        function reindexAnggota() {
            const cards = daftarAnggota.querySelectorAll('.anggota-card');
            cards.forEach((card, i) => {
                card.querySelector('.anggota-nomor').textContent = `#${i + 1}`;
                card.querySelectorAll('input, select').forEach(el => {
                    const fieldMatch = el.dataset.field || (el.name && el.name.match(/\]\[([^\]]+)\]$/)?.[1]);
                    if (fieldMatch) {
                        el.name = `anggota[${i}][${fieldMatch}]`;
                    }
                });
            });

            const total = cards.length;
            badgeSlot.textContent = `${total} / ${BATAS_ANGGOTA} slot`;
            infoSlot.innerHTML = total >= BATAS_ANGGOTA
                ? `Batas maksimal <b class="text-amber-700">${BATAS_ANGGOTA} anggota</b> sudah tercapai.`
                : `Menampilkan <b class="text-slate-700">${total}</b> dari maksimal <b>${BATAS_ANGGOTA}</b> anggota.`;

            btnTambah.disabled = total >= BATAS_ANGGOTA;
            updateRingkasDanSkor();
        }

        function updateRingkasDanSkor() {
            // Hitung KK & NIK terisi
            updateCounterDigit(inputKK, counterKK);
            let nikTerisi = 0;
            daftarAnggota.querySelectorAll('.anggota-card').forEach(card => {
                const nikInput = card.querySelector('.input-nik');
                const counter = card.querySelector('.counter-nik');
                if (nikInput && counter) {
                    updateCounterDigit(nikInput, counter);
                    if (nikInput.value.trim().length > 0) nikTerisi++;
                }
            });
            document.getElementById('ringkas-anggota').textContent = nikTerisi;

            // Hitung tanggungan
            const jumlahTanggungan = daftarAnggota.querySelectorAll('.tanggungan:checked').length;
            document.getElementById('ringkas-tanggungan').textContent = jumlahTanggungan;

            // Hitung skor & status kriteria
            let total = 0;
            const terjawab = document.querySelectorAll('#form input[type=radio]:checked');
            terjawab.forEach(r => total += Number(r.dataset.skor));

            document.querySelectorAll('.kriteria-card').forEach(card => {
                const ada = !!card.querySelector('input[type=radio]:checked');
                const badge = card.querySelector('.kriteria-status');
                const nomor = card.querySelector('.kriteria-nomor');
                badge.classList.toggle('hidden', !ada);
                card.classList.toggle('border-emerald-200', ada);
                card.classList.toggle('border-slate-200', !ada);
                nomor.classList.toggle('bg-emerald-100', ada);
                nomor.classList.toggle('text-emerald-700', ada);
                nomor.classList.toggle('bg-slate-100', !ada);
                nomor.classList.toggle('text-slate-600', !ada);
            });

            const badgeKriteria = document.getElementById('badge-kriteria');
            badgeKriteria.textContent = `${terjawab.length} / ${TOTAL_KRITERIA} terjawab`;
            badgeKriteria.classList.toggle('bg-emerald-50', terjawab.length === TOTAL_KRITERIA);
            badgeKriteria.classList.toggle('text-emerald-700', terjawab.length === TOTAL_KRITERIA);
            badgeKriteria.classList.toggle('bg-slate-100', terjawab.length !== TOTAL_KRITERIA);
            badgeKriteria.classList.toggle('text-slate-600', terjawab.length !== TOTAL_KRITERIA);
            document.getElementById('ringkas-kriteria').textContent = `${terjawab.length}/${TOTAL_KRITERIA}`;

            if (total > 0) {
                total = Math.max(total - jumlahTanggungan * 15, SKOR_MIN);
            }
            document.getElementById('skor').textContent = total;

            // Sorot estimasi desil
            let labelDesil = 'Belum dihitung';
            document.querySelectorAll('.rentang-item').forEach(item => {
                const min = Number(item.dataset.min);
                const max = Number(item.dataset.max);
                const cocok = total > 0 && total >= min && total <= max;
                item.classList.toggle('bg-indigo-100', cocok);
                item.classList.toggle('text-indigo-800', cocok);
                if (cocok) labelDesil = item.dataset.label;
            });
            document.getElementById('estimasi-desil').textContent = labelDesil;
        }

        btnTambah.addEventListener('click', () => {
            if (daftarAnggota.querySelectorAll('.anggota-card').length >= BATAS_ANGGOTA) return;
            const clone = templateAnggota.content.cloneNode(true);
            daftarAnggota.appendChild(clone);
            reindexAnggota();
            const cards = daftarAnggota.querySelectorAll('.anggota-card');
            cards[cards.length - 1].querySelector('.input-nik')?.focus();
        });

        daftarAnggota.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-hapus');
            if (!btn) return;
            btn.closest('.anggota-card').remove();
            reindexAnggota();
        });

        form.addEventListener('input', (e) => {
            if (e.target.classList.contains('digit-only')) {
                const bersih = e.target.value.replace(/\D/g, '').slice(0, 16);
                if (e.target.value !== bersih) e.target.value = bersih;
            }
            updateRingkasDanSkor();
        });

        form.addEventListener('change', updateRingkasDanSkor);

        reindexAnggota();
    </script>
@endsection
