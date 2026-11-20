<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MetodePembayaran;

class MetodePembayaranController extends Controller
{
    public function index()
    {
        $metodeList = MetodePembayaran::latest()->get();
        return view('admin.metode_pembayaran', compact('metodeList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_metode' => 'required|string|max:100',
            'kode' => 'required|string|max:50|unique:tb_metode_pembayaran,kode',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        MetodePembayaran::create([
            'nama_metode' => $request->nama_metode,
            'kode' => strtolower($request->kode),
            'status' => $request->status,
        ]);

        return redirect()->back()->with('success', 'Metode pembayaran berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $metode = MetodePembayaran::findOrFail($id);

        $request->validate([
            'nama_metode' => 'required|string|max:100',
            'kode' => 'required|string|max:50|unique:tb_metode_pembayaran,kode,' . $id . ',id_metode',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $metode->update([
            'nama_metode' => $request->nama_metode,
            'kode' => strtolower($request->kode),
            'status' => $request->status,
        ]);

        return redirect()->back()->with('success', 'Metode pembayaran berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $metode = MetodePembayaran::findOrFail($id);
        $metode->delete();

        return redirect()->back()->with('success', 'Metode pembayaran berhasil dihapus!');
    }
}