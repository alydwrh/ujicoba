<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SatisfactionController extends Controller
{
    public function index(Request $request)
    {
        // session id unik per sesi browser
        $sessionId = $request->session()->get('session_id');
        if (!$sessionId) {
            $sessionId = Str::uuid()->toString();
            $request->session()->put('session_id', $sessionId);
        }
        return view('satisfaction.index', ['sessionId' => $sessionId]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'session_id'       => 'required|string',
            'avg_scores'       => 'required|array',
            'dominant_emotion' => 'required|string',
            'satisfaction'     => 'required|integer|min:0|max:100',
            'started_at'       => 'nullable|date',
            'ended_at'         => 'nullable|date',
            'notes'            => 'nullable|string',
        ]);

        $fb = Feedback::create($data);

        return response()->json(['ok' => true, 'id' => $fb->id]);
    }

    public function stats()
    {
        // Ambil 50 data terakhir urut berdasarkan waktu ASC biar grafik rapi
        $items = Feedback::orderBy('created_at', 'asc')->take(50)->get();

        // Rata-rata satisfaction
        $avg = (int) round($items->avg('satisfaction') ?? 0);

        // Data untuk chart
        $labels = $items->pluck('created_at')->map(function ($d) {
            return $d->format('H:i:s'); // tampil jam:menit:detik
        });

        $dataSatisfaction = $items->pluck('satisfaction');

        return view('satisfaction.stats', [
            'items'            => $items,
            'avg'              => $avg,
            'labels'           => $labels,
            'dataSatisfaction' => $dataSatisfaction,
        ]);
    }
}
