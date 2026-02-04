<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Criteria;

class CriteriaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index()
    {
        $criteria = Criteria::all();
        return response()->json($criteria);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'weight' => 'required|numeric|min:0',
            'type' => 'required|in:benefit,cost',
        ]);

        $criteria = Criteria::create($validated);

        return response()->json([
            'message' => 'Kriteria berhasil ditambahkan',
            'data' => $criteria,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $criteria = Criteria::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'weight' => 'required|numeric|min:0',
            'type' => 'required|in:benefit,cost',
        ]);

        $criteria->update($validated);

        return response()->json([
            'message' => 'Kriteria berhasil diperbarui',
            'data' => $criteria,
        ]);
    }

    public function destroy($id)
    {
        $criteria = Criteria::findOrFail($id);
        $criteria->delete();

        return response()->json(['message' => 'Kriteria berhasil dihapus']);
    }
}
