<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebController extends Controller
{
    public function dashboard(Request $request)
    {
        return view('dashboard', [
            'data' => DB::table('v_hasil_survei')->orderByDesc('id_survei')->get(),
            'totalKK' => DB::table('kartu_keluarga')->count(),
            'verif' => $request->is('verifikasi'),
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

        DB::transaction(function () use ($r) {
            DB::table('kartu_keluarga')->insert([
                'no_kk' => $r->no_kk,
                'alamat_lengkap' => $r->alamat,
                'tanggal_terdaftar' => now(),
            ]);

            foreach ($r->anggota as $a) {
                if (empty($a['nik'])) continue;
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

            $id = DB::table('survei_keluarga')->insertGetId(['no_kk' => $r->no_kk, 'id_surveyor' => 2]);

            foreach ($r->jawaban as $kriteria => $opsi) {
                DB::table('detail_survei')->insert([
                    'id_survei' => $id, 'id_kriteria' => $kriteria, 'id_opsi' => $opsi,
                ]);
            }

            DB::statement('CALL hitung_skor(?)', [$id]);
        });

        return redirect('/verifikasi')->with('sukses', 'Survei berhasil disimpan');
    }

    public function verifikasi(Request $r, $id)
    {
        $r->validate(['status' => 'required|in:disetujui,ditolak']);

        DB::table('survei_keluarga')->where('id_survei', $id)->update([
            'status_verifikasi' => $r->status,
            'catatan_verifikasi' => $r->catatan,
            'id_verifikator' => 3,
            'tanggal_verifikasi' => now(),
        ]);

        return back()->with('sukses', 'Verifikasi tersimpan');
    }
}