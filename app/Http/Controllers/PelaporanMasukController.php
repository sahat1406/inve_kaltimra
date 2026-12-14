<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use App\Models\Pelaporan;
use Illuminate\Http\Request;
use App\Models\FeedbackReply;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PelaporanMasukController extends Controller
{
    public function index()
    {
        return view('pelaporan-masuk.index', [
            'pelaporans'    => Pelaporan::with(['aset.lokasi', 'aset.kategori'])
                ->whereNot('status', 'selesai')
                ->orderBy('id', 'DESC')
                ->get(),
        ]);
    }

    public function detail($id)
    {
        $pelaporan      = Pelaporan::findOrFail($id);
        $feedback       = Feedback::where('pelaporan_id', $pelaporan->id)->first();
        $feedbackReply  = $feedback ? FeedbackReply::where('feedback_id', $feedback->id)->first() : null;
        return view('pelaporan-masuk.detail', [
            'pelaporan'     => $pelaporan,
            'feedback'      => $feedback,
            'feedbackReply' => $feedbackReply
        ]);
    }

    public function perbaiki($id)
    {
        $pelaporan = Pelaporan::findOrFail($id);
        $pelaporan->update(['status' => 'sedang diperbaiki']);

        return redirect()->back()->with('success', 'Berhasil mengubah status pelaporan menjadi Sedang Diperbaiki');
    }

    public function selesai(Request $request, $id)
    {
        $validated = $request->validate([
            'analisis_perbaikan' => 'required|string',
        ], [
            'analisis_perbaikan.required' => 'Analisis perbaikan wajib diisi.',
        ]);

        $pelaporan = Pelaporan::findOrFail($id);

        DB::transaction(function () use ($pelaporan, $validated) {
            $pelaporan->update(['status' => 'selesai']);

            Feedback::updateOrCreate(
                ['pelaporan_id' => $pelaporan->id],
                [
                    'analisis_perbaikan' => $validated['analisis_perbaikan'],
                    'user_id'            => Auth::id(),
                ]
            );
        });

        return redirect()->back()->with('success', 'Berhasil mengubah status pelaporan menjadi Selesai');
    }
}
