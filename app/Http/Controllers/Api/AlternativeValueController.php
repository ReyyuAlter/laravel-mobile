<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AlternativeValue;
use App\Models\Alternative;
use App\Models\Criteria;

class AlternativeValueController extends Controller
{
    /**
     * Menampilkan semua nilai alternatif beserta relasinya
     */
    public function index()
    {
        $values = AlternativeValue::with(['alternative', 'criteria'])->get();
        return response()->json($values);
    }

    /**
     * Menyimpan atau memperbarui nilai alternatif
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'alternative_id' => 'required|exists:alternatives,id',
            // ✅ disesuaikan ke tabel 'criterias'
            'criteria_id' => 'required|exists:criterias,id',
            'value' => 'required|numeric',
        ]);

        $value = AlternativeValue::updateOrCreate(
            [
                'alternative_id' => $validated['alternative_id'],
                'criteria_id' => $validated['criteria_id'],
            ],
            ['value' => $validated['value']]
        );

        return response()->json([
            'message' => 'Nilai alternatif berhasil disimpan',
            'data' => $value->load(['alternative', 'criteria'])
        ], 201);
    }

    /**
     * Menampilkan 1 nilai alternatif berdasarkan ID
     */
    public function show($id)
    {
        $value = AlternativeValue::with(['alternative', 'criteria'])->findOrFail($id);
        return response()->json($value);
    }

    /**
     * Memperbarui nilai alternatif
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'value' => 'required|numeric',
        ]);

        $value = AlternativeValue::findOrFail($id);
        $value->update($validated);

        return response()->json([
            'message' => 'Nilai alternatif berhasil diperbarui',
            'data' => $value->load(['alternative', 'criteria'])
        ]);
    }

    /**
     * Menghapus nilai alternatif
     */
    public function destroy($id)
    {
        $value = AlternativeValue::findOrFail($id);
        $value->delete();

        return response()->json(['message' => 'Nilai alternatif berhasil dihapus']);
    }
}
