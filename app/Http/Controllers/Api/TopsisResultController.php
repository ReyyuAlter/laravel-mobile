<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Alternative;
use App\Models\Criteria;
use App\Models\AlternativeValue;
use App\Models\TopsisResult;
use Illuminate\Support\Facades\DB;

class TopsisResultController extends Controller
{
    /**
     * Jalankan perhitungan TOPSIS dan simpan hasil ke tabel topsis_results
     */
    public function compute()
    {
        DB::beginTransaction();
        try {
            // Ambil semua data
            $criteria = Criteria::all();
            $alternatives = Alternative::all();

            if ($criteria->isEmpty() || $alternatives->isEmpty()) {
                return response()->json(['message' => 'Data kriteria atau alternatif belum lengkap!'], 422);
            }

            // Ambil matriks nilai alternatif x kriteria
            $matrix = [];
            foreach ($alternatives as $alt) {
                foreach ($criteria as $crit) {
                    $val = AlternativeValue::where('alternative_id', $alt->id)
                        ->where('criteria_id', $crit->id)
                        ->value('value');

                    $matrix[$alt->id][$crit->id] = $val ?? 0;
                }
            }

            // 1️⃣ Normalisasi matriks
            $normalized = [];
            foreach ($criteria as $crit) {
                $sumSquares = 0;
                foreach ($alternatives as $alt) {
                    $sumSquares += pow($matrix[$alt->id][$crit->id], 2);
                }
                $denominator = sqrt($sumSquares);

                foreach ($alternatives as $alt) {
                    $normalized[$alt->id][$crit->id] = $denominator == 0
                        ? 0
                        : $matrix[$alt->id][$crit->id] / $denominator;
                }
            }

            // 2️⃣ Matriks ternormalisasi berbobot
            $weighted = [];
            foreach ($criteria as $crit) {
                foreach ($alternatives as $alt) {
                    $weighted[$alt->id][$crit->id] = $normalized[$alt->id][$crit->id] * $crit->weight;
                }
            }

            // 3️⃣ Tentukan solusi ideal (+) dan negatif (-)
            $idealPositive = [];
            $idealNegative = [];
            foreach ($criteria as $crit) {
                $colValues = array_column($weighted, $crit->id);
                if ($crit->type === 'benefit') {
                    $idealPositive[$crit->id] = max($colValues);
                    $idealNegative[$crit->id] = min($colValues);
                } else {
                    $idealPositive[$crit->id] = min($colValues);
                    $idealNegative[$crit->id] = max($colValues);
                }
            }

            // 4️⃣ Hitung jarak positif & negatif
            $distancePositive = [];
            $distanceNegative = [];
            foreach ($alternatives as $alt) {
                $sumPos = 0;
                $sumNeg = 0;
                foreach ($criteria as $crit) {
                    $sumPos += pow($weighted[$alt->id][$crit->id] - $idealPositive[$crit->id], 2);
                    $sumNeg += pow($weighted[$alt->id][$crit->id] - $idealNegative[$crit->id], 2);
                }
                $distancePositive[$alt->id] = sqrt($sumPos);
                $distanceNegative[$alt->id] = sqrt($sumNeg);
            }

            // 5️⃣ Hitung skor preferensi
            $scores = [];
            foreach ($alternatives as $alt) {
                $dPos = $distancePositive[$alt->id];
                $dNeg = $distanceNegative[$alt->id];
                $scores[$alt->id] = ($dPos + $dNeg == 0) ? 0 : $dNeg / ($dPos + $dNeg);
            }

            // 6️⃣ Urutkan dan beri peringkat
            arsort($scores);
            $rank = 1;
            $results = [];

            // Hapus data lama
            TopsisResult::truncate();

            foreach ($scores as $altId => $score) {
                $res = TopsisResult::create([
                    'alternative_id' => $altId,
                    'score' => $score,
                    'rank' => $rank++,
                ]);

                $results[] = [
                    'alternative' => Alternative::find($altId),
                    'score' => $score,
                    'rank' => $res->rank,
                ];
            }

            DB::commit();
            return response()->json(['message' => 'Perhitungan TOPSIS berhasil', 'data' => $results]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Menampilkan hasil TOPSIS terakhir
     */
    public function index()
    {
        $results = TopsisResult::with('alternative')->orderBy('rank')->get();
        return response()->json($results);
    }

    /**
     * Hapus hasil TOPSIS (reset)
     */
    public function destroyAll()
    {
        TopsisResult::truncate();
        return response()->json(['message' => 'Semua hasil TOPSIS telah dihapus']);
    }
}
