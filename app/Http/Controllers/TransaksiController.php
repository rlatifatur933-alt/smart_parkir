<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaksi;
use App\Models\Kendaraan;
use App\Models\AreaParkir;
use App\Models\Tarif;
use App\Models\LogAktivitas;
use App\Models\MetodePembayaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function index()
    {
        $areas = AreaParkir::all();
        $transaksiAktif = Transaksi::with(['kendaraan', 'area', 'tarif'])
            ->where('status', 'masuk')
            ->orderBy('waktu_masuk', 'desc')
            ->get();

        $metodePembayaran = MetodePembayaran::where('status', 'aktif')
            ->orderBy('id_metode')
            ->get();

        return view('parkir.index', compact('areas', 'transaksiAktif', 'metodePembayaran'));
    }

    public function parkirMasuk(Request $request)
    {
        $validated = $request->validate([
            'plat_nomor' => 'required|string|max:15',
            'jenis_kendaraan' => 'required|in:motor,mobil',
            'id_area' => 'required|exists:tb_area_parkir,id_area',
            'warna' => 'nullable|string|max:20',
            'pemilik' => 'nullable|string|max:100',
        ]);

        $platSudahAda = Kendaraan::where('plat_nomor', strtoupper($validated['plat_nomor']))
            ->whereHas('transaksiAktif', function($query) {
                $query->where('status', 'masuk');
            })
            ->exists();

        if ($platSudahAda) {
            return response()->json([
                'success' => false,
                'message' => 'Plat nomor sudah tersedia (kendaraan sedang parkir)!'
            ], 422);
        }

        $area = AreaParkir::findOrFail($validated['id_area']);
        if ($area->terisi >= $area->kapasitas) {
            return response()->json([
                'success' => false,
                'message' => 'Area parkir sudah penuh!'
            ], 422);
        }

        $kendaraan = Kendaraan::firstOrCreate(
            ['plat_nomor' => strtoupper($validated['plat_nomor'])],
            [
                'jenis_kendaraan' => $validated['jenis_kendaraan'],
                'warna' => $validated['warna'] ?? 'Tidak diketahui',
                'pemilik' => $validated['pemilik'] ?? 'Umum',
                'id_user' => auth()->id(),
            ]
        );

        $tarif = Tarif::where('jenis_kendaraan', $validated['jenis_kendaraan'])->first();
        if (!$tarif) {
            return response()->json([
                'success' => false,
                'message' => 'Tarif untuk jenis kendaraan ini belum diatur!'
            ], 422);
        }

        $transaksi = Transaksi::create([
            'id_kendaraan' => $kendaraan->id_kendaraan,
            'id_area' => $validated['id_area'],
            'id_tarif' => $tarif->id_tarif,
            'id_user' => auth()->id(),
            'waktu_masuk' => now(),
            'status' => 'masuk',
            'biaya_total' => 0,
        ]);

        $area->increment('terisi');

        LogAktivitas::create([
            'id_user' => auth()->id(),
            'aktivitas' => 'Kendaraan masuk: ' . $kendaraan->plat_nomor,
            'waktu_aktivitas' => now(),
        ]);

        $transaksi->load(['kendaraan', 'area', 'user']);

        $userLogin = auth()->user();
        $namaPetugas = $userLogin->nama_lengkap ?? ($transaksi->user->nama_lengkap ?? 'Petugas');

        return response()->json([
            'success' => true,
            'message' => 'Kendaraan berhasil masuk!',
            'data' => [
                'plat_nomor' => $transaksi->kendaraan->plat_nomor,
                'jenis_kendaraan' => ucfirst($transaksi->kendaraan->jenis_kendaraan),
                'nama_area' => $transaksi->area->nama_area ?? '-',
                'pemilik' => $transaksi->kendaraan->pemilik ?? 'Umum',
                'nama_petugas' => $namaPetugas,
                'waktu_masuk' => Carbon::parse($transaksi->waktu_masuk)->format('d/m/Y H:i')
            ]
        ]);
    }

    public function parkirKeluar(Request $request, $id_parkir)
    {
        DB::beginTransaction();
        try {
            $transaksi = Transaksi::with(['kendaraan', 'tarif', 'area', 'user'])->findOrFail($id_parkir);

            if ($transaksi->status === 'keluar') {
                return response()->json(['success' => false, 'message' => 'Kendaraan sudah keluar!'], 400);
            }

            $waktuMasuk = Carbon::parse($transaksi->waktu_masuk);
            $waktuKeluar = Carbon::now();

            $totalMenit = max(1, $waktuMasuk->diffInMinutes($waktuKeluar));
            // 1 jam 3 menit (63 mnt) -> tetap 1 jam; mulai 1 jam 30 menit (90 mnt) -> jadi 2 jam
            $durasiJam = (int) floor(($totalMenit + 30) / 60);
            $durasiJam = max(1, $durasiJam);

            $jenisKendaraan = strtolower($transaksi->kendaraan->jenis_kendaraan ?? '');

            if ($jenisKendaraan === 'motor') {
                // Tarif Stasiun Gubeng Surabaya (Motor):
                // Jam ke-1: Rp 3.000 | Jam berikutnya: Rp 2.000 | Maks. harian: Rp 13.000 | Inap: Rp 12.000/hari
                $tarifAwal = 3000;
                $tarifJamBerikutnya = (int) ($transaksi->tarif->tarif_per_jam ?? 2000);
                $maksimalHarian = 13000;
                $tarifInapPerHari = 12000;

                if ($durasiJam <= 24) {
                    $biaya = $tarifAwal + max(0, $durasiJam - 1) * $tarifJamBerikutnya;
                    $biayaTotal = min($biaya, $maksimalHarian);
                } else {
                    $hariMenginap = (int) floor(($durasiJam - 1) / 24);
                    $jamHariBerjalan = (($durasiJam - 1) % 24) + 1;

                    $biayaInap = $hariMenginap * $tarifInapPerHari;
                    $biayaHariBerjalan = min(
                        $tarifAwal + max(0, $jamHariBerjalan - 1) * $tarifJamBerikutnya,
                        $maksimalHarian
                    );

                    $biayaTotal = $biayaInap + $biayaHariBerjalan;
                }
            } elseif ($jenisKendaraan === 'mobil') {
                // Tarif Mobil: Jam ke-1 Rp 5.000 | Jam berikutnya Rp 3.000
                $tarifAwal = 5000;
                $tarifJamBerikutnya = 3000;
                $biayaTotal = $tarifAwal + max(0, $durasiJam - 1) * $tarifJamBerikutnya;
            } else {
                $biayaTotal = $durasiJam * ($transaksi->tarif->tarif_per_jam ?? 0);
            }

            $metodePembayaran = $request->input('metode_pembayaran', 'cash');

            $transaksi->update([
                'waktu_keluar' => $waktuKeluar,
                'durasi_jam' => $durasiJam,
                'biaya_total' => $biayaTotal,
                'metode_pembayaran' => $metodePembayaran,
                'status' => 'keluar'
            ]);

            if ($transaksi->area && $transaksi->area->terisi > 0) {
                $transaksi->area->decrement('terisi');
            }

            LogAktivitas::create([
                'id_user' => auth()->id() ?? 1,
                'aktivitas' => 'Kendaraan keluar: ' . $transaksi->kendaraan->plat_nomor . ' (Biaya: Rp ' . number_format($biayaTotal, 0, ',', '.') . ' - ' . strtoupper($metodePembayaran) . ')',
                'waktu_aktivitas' => $waktuKeluar
            ]);

            DB::commit();

            $userLogin = auth()->user();
            $namaPetugas = $userLogin->nama_lengkap ?? ($transaksi->user->nama_lengkap ?? 'Petugas');

            return response()->json([
                'success' => true,
                'message' => 'Berhasil keluar!',
                'data' => [
                    'id_parkir' => $transaksi->id_parkir,
                    'plat_nomor' => $transaksi->kendaraan->plat_nomor,
                    'pemilik' => $transaksi->kendaraan->pemilik ?? 'Umum',
                    'nama_petugas' => $namaPetugas,
                    'waktu_masuk' => $waktuMasuk->format('d/m/Y H:i'),
                    'waktu_keluar' => $waktuKeluar->format('d/m/Y H:i'),
                    'durasi_jam' => $durasiJam,
                    'biaya_total' => $biayaTotal,
                    'formatted_biaya' => 'Rp ' . number_format($biayaTotal, 0, ',', '.'),
                    'metode_pembayaran' => strtoupper($metodePembayaran)
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}