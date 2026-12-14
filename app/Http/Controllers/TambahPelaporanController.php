<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Pelaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class TambahPelaporanController extends Controller
{
    public function index()
    {
        return view('tambah-pelaporan.index');
    }

    public function getDataAset(Request $request)
    {
        $aset = Aset::with(['kategori', 'lokasi'])
            ->where('kd_aset', $request->input('result'))
            ->first();

        return response()->json([
            'id'       => $aset?->id,
            'nm_aset'  => $aset?->nm_aset,
            'kategori' => $aset?->kategori?->kategori,
            'lokasi'   => $aset?->lokasi?->lokasi,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'aset_id'         => 'required|exists:asets,id',
            'judul'           => 'required|string|max:255',
            'titik_koordinat' => 'required|string|max:255',
            'kondisi_aset'    => 'required'
        ], [
            'aset_id.required'         => 'Silakan scan barcode atau klik Cek Data aset terlebih dahulu !',
            'aset_id.exists'           => 'Data aset tidak ditemukan !',
            'judul.required'           => 'Judul laporan wajib diisi !',
            'titik_koordinat.required' => 'Titik koordinat wajib diisi !',
            'kondisi_aset.required'    => 'Kondisi aset wajib dipilih !'
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        Pelaporan::create([
            'aset_id'         => $request->aset_id,
            'judul'           => $request->judul,
            'titik_koordinat' => $request->titik_koordinat,
            'deskripsi'       => $request->kondisi_aset,
            'user_id'         => Auth::id()
        ]);

        return redirect('/tambah-pelaporan')->with('success', 'Berhasil menambahkan pelaporan baru');
    }
}
