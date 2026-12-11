<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Illuminate\Http\Request;

class TransaksiController extends Controller
{
    // Menampilkan dashboard dan riwayat transaksi
    public function index()
    {
        $totalMasuk = Transaksi::where('jenis', 'masuk')
            ->sum('nominal');

        $totalKeluar = Transaksi::where('jenis', 'keluar')
            ->sum('nominal');

        $saldo = $totalMasuk - $totalKeluar;

        $transaksi = Transaksi::orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('index', compact(
            'totalMasuk',
            'totalKeluar',
            'saldo',
            'transaksi'
        ));
    }

    // Menyimpan transaksi baru
    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d',
            'keterangan' => 'required|string|max:255',
            'jenis' => 'required|in:masuk,keluar',
            'nominal' => 'required|integer|min:1|max:2147483647',
        ]);

        Transaksi::create($data);

        return redirect()
            ->route('transaksi.index')
            ->with('success', 'Transaksi berhasil ditambahkan.');
    }

    // Menghapus transaksi
    public function destroy(Transaksi $transaksi)
    {
        $transaksi->delete();

        return redirect()
            ->route('transaksi.index')
            ->with('success', 'Transaksi berhasil dihapus.');
    }
}
