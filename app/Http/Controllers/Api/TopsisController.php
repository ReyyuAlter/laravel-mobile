<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alternative;
use App\Models\AlternativeValue;
use App\Models\Criteria;
use App\Models\TopsisResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TopsisController extends Controller
{
    /**
     * Jalankan perhitungan TOPSIS
     */
    public function calculate()
    {
        try {
            // Hapus hasil lama sebelum menghitung ulang
            TopsisResult::truncate();

            $criterias = Criteria::all();
            $alternatives = Alternative::all();

            if ($criterias->isEmpty() || $alternatives->isEmpty()) {
                return response()->json(['message' => 'Data kriteria atau alternatif belum lengkap.'], 400);
            }

            // Ambil nilai alternatif per kriteria
            $matrix = [];
            foreach ($alternatives as $alt) {
                $values = AlternativeValue::where('alternative_id', $alt->id)->pluck('value', 'criteria_id');
                if ($values->count() < $criterias->count()) {
                    return response()->json(['message' => "Alternatif {$alt->name} belum memiliki semua nilai kriteria."], 400);
                }
                $matrix[$alt->id] = $values;
            }

            // Normalisasi matrix
            $normalized = [];
            foreach ($criterias as $criteria) {
                $sumSquares = 0;
                foreach ($alternatives as $alt) {
                    $sumSquares += pow($matrix[$alt->id][$criteria->id], 2);
                }
                $denominator = sqrt($sumSquares);
                foreach ($alternatives as $alt) {
                    $normalized[$alt->id][$criteria->id] = $matrix[$alt->id][$criteria->id] / $denominator;
                }
            }

            // Pembobotan
            $weighted = [];
            foreach ($criterias as $criteria) {
                foreach ($alternatives as $alt) {
                    $weighted[$alt->id][$criteria->id] = $normalized[$alt->id][$criteria->id] * $criteria->weight;
                }
            }

            // Solusi ideal positif & negatif
            $idealPositive = [];
            $idealNegative = [];
            foreach ($criterias as $criteria) {
                $column = array_column($weighted, $criteria->id);
                if ($criteria->type === 'benefit') {
                    $idealPositive[$criteria->id] = max(array_column($weighted, $criteria->id));
                    $idealNegative[$criteria->id] = min(array_column($weighted, $criteria->id));
                } else {
                    $idealPositive[$criteria->id] = min(array_column($weighted, $criteria->id));
                    $idealNegative[$criteria->id] = max(array_column($weighted, $criteria->id));
                }
            }

            // Jarak ke solusi ideal
            $distancePositive = [];
            $distanceNegative = [];
            foreach ($alternatives as $alt) {
                $sumPos = 0;
                $sumNeg = 0;
                foreach ($criterias as $criteria) {
                    $sumPos += pow($weighted[$alt->id][$criteria->id] - $idealPositive[$criteria->id], 2);
                    $sumNeg += pow($weighted[$alt->id][$criteria->id] - $idealNegative[$criteria->id], 2);
                }
                $distancePositive[$alt->id] = sqrt($sumPos);
                $distanceNegative[$alt->id] = sqrt($sumNeg);
            }

            // Nilai preferensi (skor)
            $scores = [];
            foreach ($alternatives as $alt) {
                $scores[$alt->id] = $distanceNegative[$alt->id] / ($distanceNegative[$alt->id] + $distancePositive[$alt->id]);
            }

            // Urutkan berdasarkan skor
            arsort($scores);

            // Simpan ke tabel hasil
            $rank = 1;
            foreach ($scores as $altId => $score) {
                TopsisResult::create([
                    'alternative_id' => $altId,
                    'score' => $score,
                    'rank' => $rank++
                ]);
            }

            $results = TopsisResult::with('alternative')->orderBy('rank', 'asc')->get();

            return response()->json([
                'message' => 'Perhitungan TOPSIS berhasil!',
                'data' => $results
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan saat menghitung TOPSIS',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
