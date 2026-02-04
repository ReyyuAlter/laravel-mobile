<?php

namespace App\Services;

use App\Models\Alternative;
use App\Models\Criteria;
use App\Models\AlternativeValue;

class TopsisService
{
    public function compute($alternatives, $criteria)
    {
        // Ambil semua nilai dari tabel pivot alternative_values
        $matrix = [];
        foreach ($alternatives as $alt) {
            foreach ($criteria as $c) {
                $value = $alt->values->where('criteria_id', $c->id)->first()->value ?? 0;
                $matrix[$alt->id][$c->id] = (float)$value;
            }
        }

        // Step 1: Normalisasi matriks
        $divisor = [];
        foreach ($criteria as $c) {
            $sum = 0;
            foreach ($alternatives as $a) {
                $sum += pow($matrix[$a->id][$c->id], 2);
            }
            $divisor[$c->id] = sqrt($sum);
        }

        $normalized = [];
        foreach ($alternatives as $a) {
            foreach ($criteria as $c) {
                $normalized[$a->id][$c->id] = $divisor[$c->id] == 0 ? 0 : $matrix[$a->id][$c->id] / $divisor[$c->id];
            }
        }

        // Step 2: Pembobotan
        $weighted = [];
        foreach ($alternatives as $a) {
            foreach ($criteria as $c) {
                $weighted[$a->id][$c->id] = $normalized[$a->id][$c->id] * $c->weight;
            }
        }

        // Step 3: Tentukan solusi ideal positif & negatif
        $idealPos = [];
        $idealNeg = [];
        foreach ($criteria as $c) {
            $values = array_column(array_map(fn($a) => ['v' => $weighted[$a->id][$c->id]], $alternatives->all()), 'v');
            if ($c->type == 'benefit') {
                $idealPos[$c->id] = max($values);
                $idealNeg[$c->id] = min($values);
            } else {
                $idealPos[$c->id] = min($values);
                $idealNeg[$c->id] = max($values);
            }
        }

        // Step 4: Hitung jarak ke solusi ideal
        $dPos = [];
        $dNeg = [];
        foreach ($alternatives as $a) {
            $sumPos = 0;
            $sumNeg = 0;
            foreach ($criteria as $c) {
                $sumPos += pow($weighted[$a->id][$c->id] - $idealPos[$c->id], 2);
                $sumNeg += pow($weighted[$a->id][$c->id] - $idealNeg[$c->id], 2);
            }
            $dPos[$a->id] = sqrt($sumPos);
            $dNeg[$a->id] = sqrt($sumNeg);
        }

        // Step 5: Hitung skor preferensi
        $results = [];
        foreach ($alternatives as $a) {
            $score = ($dPos[$a->id] + $dNeg[$a->id]) == 0
                ? 0
                : $dNeg[$a->id] / ($dPos[$a->id] + $dNeg[$a->id]);

            $results[] = [
                'id' => $a->id,
                'alternative_name' => $a->name,
                'score' => round($score, 6),
            ];
        }

        // Urutkan hasil dari skor tertinggi
        usort($results, fn($a, $b) => $b['score'] <=> $a['score']);

        // Tambahkan ranking
        foreach ($results as $i => &$r) {
            $r['rank'] = $i + 1;
        }

        return ['results' => $results];
    }
}
