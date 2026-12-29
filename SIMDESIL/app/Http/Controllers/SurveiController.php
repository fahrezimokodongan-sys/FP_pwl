<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SurveiController extends Controller
{
    public function index()
    {
        return DB::table('v_hasil_survei')->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'no_kk' => 'required',
            'id_surveyor' => 'required',
            'jawaban' => 'required|array',
        ]);

        $id = DB::transaction(function () use ($request) {
            $id = DB::table('survei_keluarga')->insertGetId([
                'no_kk' => $request->no_kk,
                'id_surveyor' => $request->id_surveyor,
            ]);

            foreach ($request->jawaban as $j) {
                DB::table('detail_survei')->insert([
                    'id_survei' => $id,
                    'id_kriteria' => $j['id_kriteria'],
                    'id_opsi' => $j['id_opsi'],
                ]);
            }

            DB::statement('CALL hitung_skor(?)', [$id]);

            return $id;
        });

        return DB::table('v_hasil_survei')->where('id_survei', $id)->first();
    }
}