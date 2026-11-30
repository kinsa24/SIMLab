<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\Penandatangan;
use App\Models\SuratSignature;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class BebasLabController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        $surat = $user->suratSignatures()
            ->where('jenis_surat', 'surat_bebas_laboratorium')
            ->first();

        $pinjamanAktif = $user->peminjamans()
            ->whereIn('status', ['menunggu', 'disetujui', 'dipinjam', 'menunggu_pengembalian'])
            ->with('details.barang.laboratorium')
            ->get();

        return Inertia::render('User/Mahasiswa/BebasLab/Main/index', [
            'user' => [
                'nama_lengkap' => $user->nama_lengkap,
                'identifier' => $user->identifier,
                'alamat' => $user->alamat,
                'no_hp' => $user->no_hp,
            ],
            'surat' => $surat ? [
                'token' => $surat->token,
                'tanggal_terbit' => $surat->tanggal_terbit->translatedFormat('j M Y'),
            ] : null,
            'pinjamanList' => $pinjamanAktif->flatMap(function ($peminjaman) {
                return $peminjaman->details->map(function ($detail) use ($peminjaman) {
                    return [
                        'id' => $detail->id,
                        'peminjaman_id' => $peminjaman->id,
                        'nama_barang' => $detail->barang->nama_barang ?? '-',
                        'nama_lab' => $detail->barang->laboratorium?->nama_lab ?? '-',
                        'tanggal_pinjam' => $peminjaman->tanggal_pinjam->translatedFormat('j M Y'),
                        'status' => $peminjaman->status,
                    ];
                });
            }),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'alamat' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'regex:/^[0-9]{9,15}$/'],
        ], [
            'alamat.required' => 'Alamat wajib diisi.',
            'alamat.max' => 'Alamat maksimal 100 karakter.',
            'no_hp.required' => 'Kontak wajib diisi.',
            'no_hp.regex' => 'Kontak harus berupa 9-15 digit angka.',
        ]);

        $user = Auth::user();

        $pinjamanAktif = $user->peminjamans()
            ->whereIn('status', ['menunggu', 'disetujui', 'dipinjam', 'menunggu_pengembalian'])
            ->exists();

        if ($pinjamanAktif) {
            return back()->withErrors([
                'pinjaman' => 'Anda masih memiliki pinjaman yang belum selesai. Surat bebas laboratorium tidak dapat dibuat.',
            ]);
        }

        $existing = $user->suratSignatures()
            ->where('jenis_surat', 'surat_bebas_laboratorium')
            ->first();

        if ($existing) {
            return to_route('mahasiswa.bebas-lab');
        }

        // Simpan input modal ke profil user (prefill berikutnya) — kolom DB tetap.
        $user->update([
            'alamat' => $validated['alamat'],
            'no_hp' => $validated['no_hp'],
        ]);

        $penandatangan = Penandatangan::resolve(
            Penandatangan::JENIS_SURAT_BEBAS_LAB,
            Penandatangan::KEPALA_LABORATORIUM,
        );

        SuratSignature::create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => $penandatangan['nama'] ?? config('surat.kepala_lab.nama'),
            'penandatangan_jabatan' => $penandatangan['jabatan'] ?? config('surat.kepala_lab.jabatan'),
            'penandatangan_nip' => $penandatangan['nip'] ?? config('surat.kepala_lab.nip'),
            'tanggal_terbit' => Carbon::now()->toDateString(),
            'perihal' => 'Surat Keterangan Bebas Laboratorium',
            'detail' => [
                'nama_lengkap' => $user->nama_lengkap,
                'identifier' => $user->identifier,
                'alamat' => $validated['alamat'],
                'no_hp' => $validated['no_hp'],
            ],
        ]);

        // Status "Bebas Lab" di halaman admin ikut segar tanpa reload.
        safeBroadcastUserChanged('updated', $user->getMorphClass(), $user->id);

        return to_route('mahasiswa.bebas-lab');
    }

    public function unduh(string $token)
    {
        $surat = SuratSignature::where('token', $token)
            ->where('jenis_surat', 'surat_bebas_laboratorium')
            ->where('status', 'valid')
            ->where('user_type', Auth::user()->getMorphClass())
            ->where('user_id', Auth::id())
            ->first();

        if (! $surat) {
            abort(404, 'Surat tidak ditemukan.');
        }

        $qrUrl = route('verifikasi.show', $surat->token);
        $qrSvg = QrCode::format('svg')->size(200)->generate($qrUrl);
        $qrBase64 = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);

        $pdf = Pdf::loadView('pdf.surat-bebas-lab', [
            'penandatangan_nama' => $surat->penandatangan_nama,
            'penandatangan_jabatan' => $surat->penandatangan_jabatan,
            'penandatangan_nip' => $surat->penandatangan_nip,
            'tanggal_terbit' => $surat->tanggal_terbit->locale('id')->translatedFormat('j M Y'),
            'detail' => $surat->detail,
            'qr_code' => $qrBase64,
        ]);

        // Inline: PDF dibuka di penampil PDF browser, bukan diunduh.
        return $pdf->stream($this->namaBerkas($surat));
    }

    /**
     * Nama berkas surat: "BebasLab_<Nama Mahasiswa>.pdf".
     * Nama diambil dari snapshot detail surat (sama dengan yang tercetak),
     * lalu karakter yang tidak sah untuk nama berkas dibuang.
     */
    private function namaBerkas(SuratSignature $surat): string
    {
        $nama = (string) ($surat->detail['nama_lengkap'] ?? '');
        $nama = preg_replace('/[\\\\\/:*?"<>|]+/', ' ', $nama) ?? '';
        $nama = trim(preg_replace('/\s+/', ' ', $nama) ?? '');

        return 'BebasLab_'.($nama !== '' ? $nama : 'Mahasiswa').'.pdf';
    }
}
