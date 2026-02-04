<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Alternative;

class AlternativeController extends Controller
{
    /**
     * Menampilkan semua alternatif dengan relasi nilai dan kriteria
     */
    public function index()
    {
        $alternatives = Alternative::with('values.criteria')->get();
        return response()->json($alternatives);
    }

    /**
     * Menyimpan alternatif baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'address' => 'nullable|string|max:255',
        ]);

        $alternative = Alternative::create($validated);

        return response()->json([
            'message' => 'Alternatif berhasil ditambahkan',
            'data' => $alternative
        ], 201);
    }

    /**
     * Menampilkan detail 1 alternatif
     */
    public function show($id)
    {
        $alternative = Alternative::with('values.criteria')->findOrFail($id);
        return response()->json($alternative);
    }

    /**
     * Memperbarui data alternatif
     */
    public function update(Request $request, $id)
    {
        $alternative = Alternative::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'address' => 'nullable|string|max:255',
        ]);

        $alternative->update($validated);

        return response()->json([
            'message' => 'Alternatif berhasil diperbarui',
            'data' => $alternative
        ]);
    }

    /**
     * Menghapus alternatif
     */
    public function destroy($id)
    {
        $alternative = Alternative::findOrFail($id);
        $alternative->delete();

        return response()->json(['message' => 'Alternatif berhasil dihapus']);
    }
}
