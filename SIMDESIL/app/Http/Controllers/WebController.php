<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WebController extends Controller
{
    private function baseSurveiQuery()
    {
        return DB::table('v_hasil_survei as v')
            ->join('survei_keluarga as s', 's.id_survei', '=', 'v.id_survei')
            ->leftJoin('users as srv', 'srv.id_user', '=', 's.id_surveyor')
            ->leftJoin('users as ver', 'ver.id_user', '=', 's.id_verifikator')
            ->select(
                'v.*',
                's.id_surveyor',
                's.id_verifikator',
                's.tanggal_survei',
                's.catatan_verifikasi',
                's.tanggal_verifikasi',
                'srv.nama_lengkap as nama_surveyor',
                'ver.nama_lengkap as nama_verifikator'
            );
    }

    public function dashboard(Request $request)
    {
        $user = $request->attributes->get('authUser');
        $verif = $request->is('verifikasi');

        $scopedQuery = $this->baseSurveiQuery();
        if ($user->role === 'surveyor') {
            $scopedQuery->where('s.id_surveyor', $user->id_user);
        }

        $allRows = $scopedQuery->orderByDesc('v.id_survei')->get();

        $totalKK = $user->role === 'surveyor'
            ? $allRows->pluck('no_kk')->unique()->count()
            : DB::table('kartu_keluarga')->count();

        $stats = [
            'total_kk' => $totalKK,
            'total_survei' => $allRows->count(),
            'menunggu' => $allRows->where('status_verifikasi', 'menunggu')->count(),
            'disetujui' => $allRows->where('status_verifikasi', 'disetujui')->count(),
            'ditolak' => $allRows->where('status_verifikasi', 'ditolak')->count(),
        ];

        $rentangDesil = DB::table('rentang_desil')->orderBy('id_desil')->get();
        $rekapDesil = $rentangDesil->map(function ($r) use ($allRows) {
            $jumlah = $allRows->where('kelompok_desil', $r->kelompok_desil)->count();
            $persen = $allRows->count() > 0 ? round(($jumlah / $allRows->count()) * 100) : 0;

            return (object) [
                'kelompok_desil' => $r->kelompok_desil,
                'keterangan' => $r->keterangan,
                'skor_min' => $r->skor_min,
                'skor_maks' => $r->skor_maks,
                'jumlah' => $jumlah,
                'persen' => $persen,
            ];
        });

        // Filter dari query string (pencarian, status, desil)
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', $verif ? 'menunggu' : '');
        $desil = (string) $request->query('desil', '');

        $data = $allRows;

        if ($q !== '') {
            $needle = mb_strtolower($q);
            $data = $data->filter(function ($row) use ($needle) {
                return str_contains(mb_strtolower((string) $row->no_kk), $needle)
                    || str_contains(mb_strtolower((string) $row->kepala_keluarga), $needle)
                    || str_contains(mb_strtolower((string) $row->alamat_lengkap), $needle)
                    || str_contains(mb_strtolower((string) ($row->nama_surveyor ?? '')), $needle);
            });
        }

        if (in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $data = $data->where('status_verifikasi', $status);
        }

        if ($desil !== '') {
            $data = $data->where('kelompok_desil', $desil);
        }

        if ($verif) {
            $urutan = ['menunggu' => 0, 'ditolak' => 1, 'disetujui' => 2];
            $data = $data->sortBy([
                fn ($a, $b) => ($urutan[$a->status_verifikasi] ?? 9) <=> ($urutan[$b->status_verifikasi] ?? 9),
                fn ($a, $b) => $b->id_survei <=> $a->id_survei,
            ]);
        }

        $rejectedList = $user->role === 'surveyor'
            ? $allRows->where('status_verifikasi', 'ditolak')->values()
            : collect();

        return view('dashboard', [
            'data' => $data->values(),
            'stats' => $stats,
            'rekapDesil' => $rekapDesil,
            'rentangDesil' => $rentangDesil,
            'rejectedList' => $rejectedList,
            'verif' => $verif,
            'filterQ' => $q,
            'filterStatus' => $status,
            'filterDesil' => $desil,
        ]);
    }

    public function show(Request $request, $id)
    {
        $user = $request->attributes->get('authUser');

        $survei = $this->baseSurveiQuery()
            ->where('v.id_survei', (int) $id)
            ->first();

        if (! $survei) {
            return redirect('/')->with('error', 'Data survei tidak ditemukan.');
        }

        if ($user->role === 'surveyor' && (int) $survei->id_surveyor !== (int) $user->id_user) {
            return redirect('/')->with('error', 'Anda tidak memiliki akses ke survei milik surveyor lain.');
        }

        $anggota = DB::table('anggota_keluarga')
            ->where('no_kk', $survei->no_kk)
            ->orderByRaw("CASE WHEN hubungan_keluarga = 'Kepala Keluarga' THEN 0 ELSE 1 END")
            ->orderBy('tanggal_lahir')
            ->get();

        $jawaban = DB::table('detail_survei as d')
            ->join('master_kriteria as k', 'k.id_kriteria', '=', 'd.id_kriteria')
            ->join('opsi_kriteria as o', function ($join) {
                $join->on('o.id_opsi', '=', 'd.id_opsi')
                    ->on('o.id_kriteria', '=', 'd.id_kriteria');
            })
            ->where('d.id_survei', (int) $id)
            ->orderBy('k.id_kriteria')
            ->select(
                'k.id_kriteria',
                'k.kategori_kriteria',
                'k.nama_kriteria',
                'o.deskripsi_opsi',
                'd.skor_saat_survei'
            )
            ->get();

        return view('survei_detail', [
            'survei' => $survei,
            'anggota' => $anggota,
            'jawaban' => $jawaban,
        ]);
    }

    public function create()
    {
        return view('survei', [
            'kriteria' => DB::table('master_kriteria')->where('is_active', 1)->get(),
            'opsi' => DB::table('opsi_kriteria')->where('is_active', 1)->get()->groupBy('id_kriteria'),
        ]);
    }

    public function store(Request $r)
    {
        $user = $r->attributes->get('authUser');

        $r->validate([
            'no_kk' => 'required|digits:16|unique:kartu_keluarga,no_kk',
            'alamat' => 'required|string',
            'anggota' => 'required|array|min:1|max:20',
            'anggota.0.nik' => 'required',
            'anggota.0.nama' => 'required|string|max:100',
            'anggota.0.lahir' => 'required|date',
            'anggota.*.nik' => 'nullable|required_with:anggota.*.nama,anggota.*.lahir|digits:16|distinct|unique:anggota_keluarga,nik',
            'anggota.*.nama' => 'nullable|required_with:anggota.*.nik,anggota.*.lahir|string|max:100',
            'anggota.*.lahir' => 'nullable|required_with:anggota.*.nik,anggota.*.nama|date',
            'anggota.*.jk' => 'nullable|in:L,P',
            'jawaban' => 'required|array',
            'jawaban.*' => 'required',
        ], [
            'no_kk.required' => 'Nomor KK wajib diisi.',
            'no_kk.digits' => 'Nomor KK harus terdiri dari 16 digit angka.',
            'no_kk.unique' => 'Nomor KK sudah terdaftar.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'anggota.max' => 'Jumlah anggota keluarga maksimal 20 orang.',
            'anggota.0.nik.required' => 'NIK Kepala Keluarga (#1) wajib diisi.',
            'anggota.0.nama.required' => 'Nama Kepala Keluarga (#1) wajib diisi.',
            'anggota.0.lahir.required' => 'Tanggal lahir Kepala Keluarga (#1) wajib diisi.',
            'anggota.*.nik.required_with' => 'NIK wajib diisi untuk setiap anggota yang datanya diisi.',
            'anggota.*.nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'anggota.*.nik.distinct' => 'NIK tidak boleh duplikat dalam satu Kartu Keluarga.',
            'anggota.*.nik.unique' => 'Ada NIK yang sudah terdaftar di database.',
            'anggota.*.nama.required_with' => 'Nama wajib diisi untuk setiap anggota yang datanya diisi.',
            'anggota.*.lahir.required_with' => 'Tanggal lahir wajib diisi untuk setiap anggota yang datanya diisi.',
            'anggota.*.lahir.date' => 'Format tanggal lahir tidak valid.',
            'anggota.*.jk.in' => 'Jenis kelamin tidak valid.',
            'jawaban.required' => 'Kriteria sosial ekonomi wajib diisi.',
            'jawaban.*.required' => 'Semua kriteria sosial ekonomi wajib dipilih.',
        ]);

        try {
            $idSurvei = DB::transaction(function () use ($r, $user) {
                DB::table('kartu_keluarga')->insert([
                    'no_kk' => $r->no_kk,
                    'alamat_lengkap' => $r->alamat,
                    'tanggal_terdaftar' => now(),
                ]);

                foreach ($r->anggota as $a) {
                    if (empty($a['nik'])) {
                        continue;
                    }
                    DB::table('anggota_keluarga')->insert([
                        'nik' => $a['nik'],
                        'no_kk' => $r->no_kk,
                        'nama_anggota' => $a['nama'],
                        'jenis_kelamin' => $a['jk'],
                        'tanggal_lahir' => $a['lahir'],
                        'hubungan_keluarga' => $a['hubungan'],
                        'is_tanggungan' => isset($a['tanggungan']),
                    ]);
                }

                $id = DB::table('survei_keluarga')->insertGetId([
                    'no_kk' => $r->no_kk,
                    'id_surveyor' => $user->id_user,
                ]);

                foreach ($r->jawaban as $kriteria => $opsi) {
                    DB::table('detail_survei')->insert([
                        'id_survei' => $id,
                        'id_kriteria' => $kriteria,
                        'id_opsi' => $opsi,
                    ]);
                }

                DB::statement('CALL hitung_skor(?)', [$id]);

                return $id;
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan survei: '.$e->getMessage());
        }

        return redirect('/survei/'.$idSurvei)->with('sukses', 'Survei berhasil disimpan dan menunggu verifikasi.');
    }

    public function edit(Request $request, $id)
    {
        $user = $request->attributes->get('authUser');

        $survei = $this->baseSurveiQuery()
            ->where('v.id_survei', (int) $id)
            ->first();

        if (! $survei) {
            return redirect('/')->with('error', 'Data survei tidak ditemukan.');
        }

        if ((int) $survei->id_surveyor !== (int) $user->id_user) {
            return redirect('/')->with('error', 'Anda tidak memiliki akses untuk mengedit survei milik surveyor lain.');
        }

        if ($survei->status_verifikasi !== 'ditolak') {
            return redirect('/survei/'.$id)->with('error', 'Hanya survei berstatus ditolak yang dapat diedit dan diajukan ulang.');
        }

        $anggotaAwal = DB::table('anggota_keluarga')
            ->where('no_kk', $survei->no_kk)
            ->orderByRaw("CASE WHEN hubungan_keluarga = 'Kepala Keluarga' THEN 0 ELSE 1 END")
            ->orderBy('tanggal_lahir')
            ->get()
            ->map(fn ($a) => [
                'nik' => $a->nik,
                'nama' => $a->nama_anggota,
                'lahir' => $a->tanggal_lahir,
                'jk' => $a->jenis_kelamin,
                'hubungan' => $a->hubungan_keluarga,
                'tanggungan' => (bool) $a->is_tanggungan,
            ])
            ->values()
            ->all();

        $jawabanAwal = DB::table('detail_survei')
            ->where('id_survei', (int) $id)
            ->pluck('id_opsi', 'id_kriteria')
            ->all();

        return view('survei', [
            'editMode' => true,
            'survei' => $survei,
            'anggotaAwal' => $anggotaAwal,
            'jawabanAwal' => $jawabanAwal,
            'kriteria' => DB::table('master_kriteria')->where('is_active', 1)->get(),
            'opsi' => DB::table('opsi_kriteria')->where('is_active', 1)->get()->groupBy('id_kriteria'),
        ]);
    }

    public function update(Request $r, $id)
    {
        $user = $r->attributes->get('authUser');

        $survei = DB::table('survei_keluarga')->where('id_survei', (int) $id)->first();
        if (! $survei) {
            return redirect('/')->with('error', 'Data survei tidak ditemukan.');
        }

        if ((int) $survei->id_surveyor !== (int) $user->id_user) {
            return redirect('/')->with('error', 'Anda tidak memiliki akses untuk mengedit survei milik surveyor lain.');
        }

        if ($survei->status_verifikasi !== 'ditolak') {
            return redirect('/survei/'.$id)->with('error', 'Hanya survei berstatus ditolak yang dapat diedit dan diajukan ulang.');
        }

        $nikUniqueRule = Rule::unique('anggota_keluarga', 'nik')
            ->where(fn ($query) => $query->where('no_kk', '!=', $survei->no_kk));

        $r->validate([
            'alamat' => 'required|string',
            'anggota' => 'required|array|min:1|max:20',
            'anggota.0.nik' => 'required',
            'anggota.0.nama' => 'required|string|max:100',
            'anggota.0.lahir' => 'required|date',
            'anggota.*.nik' => ['nullable', 'required_with:anggota.*.nama,anggota.*.lahir', 'digits:16', 'distinct', $nikUniqueRule],
            'anggota.*.nama' => 'nullable|required_with:anggota.*.nik,anggota.*.lahir|string|max:100',
            'anggota.*.lahir' => 'nullable|required_with:anggota.*.nik,anggota.*.nama|date',
            'anggota.*.jk' => 'nullable|in:L,P',
            'jawaban' => 'required|array',
            'jawaban.*' => 'required',
        ], [
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'anggota.max' => 'Jumlah anggota keluarga maksimal 20 orang.',
            'anggota.0.nik.required' => 'NIK Kepala Keluarga (#1) wajib diisi.',
            'anggota.0.nama.required' => 'Nama Kepala Keluarga (#1) wajib diisi.',
            'anggota.0.lahir.required' => 'Tanggal lahir Kepala Keluarga (#1) wajib diisi.',
            'anggota.*.nik.required_with' => 'NIK wajib diisi untuk setiap anggota yang datanya diisi.',
            'anggota.*.nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'anggota.*.nik.distinct' => 'NIK tidak boleh duplikat dalam satu Kartu Keluarga.',
            'anggota.*.nik.unique' => 'Ada NIK yang sudah terdaftar pada Kartu Keluarga lain.',
            'anggota.*.nama.required_with' => 'Nama wajib diisi untuk setiap anggota yang datanya diisi.',
            'anggota.*.lahir.required_with' => 'Tanggal lahir wajib diisi untuk setiap anggota yang datanya diisi.',
            'anggota.*.lahir.date' => 'Format tanggal lahir tidak valid.',
            'anggota.*.jk.in' => 'Jenis kelamin tidak valid.',
            'jawaban.required' => 'Kriteria sosial ekonomi wajib diisi.',
            'jawaban.*.required' => 'Semua kriteria sosial ekonomi wajib dipilih.',
        ]);

        try {
            DB::transaction(function () use ($r, $survei, $id) {
                DB::table('kartu_keluarga')
                    ->where('no_kk', $survei->no_kk)
                    ->update(['alamat_lengkap' => $r->alamat]);

                $filledAnggota = collect($r->anggota)->filter(fn ($a) => ! empty($a['nik']))->values();
                $submittedNiks = $filledAnggota->pluck('nik')->all();

                DB::table('anggota_keluarga')
                    ->where('no_kk', $survei->no_kk)
                    ->whereNotIn('nik', $submittedNiks)
                    ->delete();

                foreach ($filledAnggota as $a) {
                    DB::table('anggota_keluarga')->updateOrInsert(
                        ['nik' => $a['nik']],
                        [
                            'no_kk' => $survei->no_kk,
                            'nama_anggota' => $a['nama'],
                            'jenis_kelamin' => $a['jk'],
                            'tanggal_lahir' => $a['lahir'],
                            'hubungan_keluarga' => $a['hubungan'],
                            'is_tanggungan' => isset($a['tanggungan']),
                        ]
                    );
                }

                foreach ($r->jawaban as $kriteria => $opsi) {
                    $exists = DB::table('detail_survei')
                        ->where('id_survei', (int) $id)
                        ->where('id_kriteria', (int) $kriteria)
                        ->exists();

                    if ($exists) {
                        DB::table('detail_survei')
                            ->where('id_survei', (int) $id)
                            ->where('id_kriteria', (int) $kriteria)
                            ->update(['id_opsi' => (int) $opsi]);
                    } else {
                        DB::table('detail_survei')->insert([
                            'id_survei' => (int) $id,
                            'id_kriteria' => (int) $kriteria,
                            'id_opsi' => (int) $opsi,
                        ]);
                    }
                }

                DB::statement('CALL hitung_skor(?)', [(int) $id]);

                DB::table('survei_keluarga')
                    ->where('id_survei', (int) $id)
                    ->update([
                        'status_verifikasi' => 'menunggu',
                        'id_verifikator' => null,
                        'catatan_verifikasi' => null,
                        'tanggal_verifikasi' => null,
                        'tanggal_survei' => now(),
                    ]);
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('error', 'Gagal memperbarui survei: '.$e->getMessage());
        }

        return redirect('/survei/'.$id)->with('sukses', 'Perbaikan survei berhasil disimpan dan diajukan ulang untuk verifikasi.');
    }

    public function verifikasi(Request $r, $id)
    {
        $user = $r->attributes->get('authUser');

        $r->validate([
            'status' => 'required|in:disetujui,ditolak',
            'catatan' => 'nullable|required_if:status,ditolak|string|max:500',
        ], [
            'status.required' => 'Keputusan verifikasi wajib dipilih.',
            'status.in' => 'Status verifikasi tidak valid.',
            'catatan.required_if' => 'Keterangan alasan wajib diisi jika survei ditolak.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $survei = DB::table('survei_keluarga')->where('id_survei', (int) $id)->first();
        if (! $survei) {
            return back()->with('error', 'Data survei tidak ditemukan.');
        }

        if ($survei->status_verifikasi !== 'menunggu') {
            return back()->with('error', 'Survei ini sudah diverifikasi sebelumnya dan tidak dapat diubah.');
        }

        try {
            DB::table('survei_keluarga')->where('id_survei', (int) $id)->update([
                'status_verifikasi' => $r->status,
                'catatan_verifikasi' => $r->filled('catatan') ? trim($r->catatan) : null,
                'id_verifikator' => $user->id_user,
                'tanggal_verifikasi' => now(),
            ]);
        } catch (QueryException $e) {
            return back()->with('error', 'Gagal menyimpan verifikasi: '.$e->getMessage());
        }

        $pesan = $r->status === 'disetujui'
            ? 'Survei berhasil disetujui.'
            : 'Survei ditolak dan alasan penolakan telah dikirim ke surveyor.';

        return back()->with('sukses', $pesan);
    }
}
