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
            'alamat' => 'required',
            'anggota.0.nik' => 'required',
            'anggota.*.nik' => 'nullable|required_with:anggota.*.nama|digits:16|distinct|unique:anggota_keluarga,nik',
            'anggota.*.nama' => 'nullable|required_with:anggota.*.nik',
            'anggota.*.lahir' => 'nullable|required_with:anggota.*.nik|date',
            'jawaban.*' => 'required',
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