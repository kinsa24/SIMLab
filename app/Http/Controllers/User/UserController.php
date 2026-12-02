<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Dosen;
use App\Models\Pengguna;
use App\Services\PeminjamanService;
use App\Services\StokBekasService;
use App\Services\StokKetersediaan;
use App\Support\EmailAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly PeminjamanService $peminjamanService,
        private readonly StokKetersediaan $stokKetersediaan,
        private readonly StokBekasService $stokBekasService,
    ) {}

    public function alatBahan(Request $request): RedirectResponse|Response
    {
        $user = Auth::user();

        $hasSurat = $user->suratSignatures()
            ->where('jenis_surat', 'surat_bebas_laboratorium')
            ->exists();

        $search = trim((string) $request->query('q', ''));
        $readIds = fn (string $key): array => collect(Arr::wrap($request->query($key, [])))
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->values()
            ->all();
        $jenisIds = $readIds('jenis');
        $kategoriIds = $readIds('kategori');

        $barangs = Barang::with(['jenis', 'kategori', 'satuan', 'laboratorium'])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('nama_barang', 'like', "%{$search}%")
                ->orWhere('kode_barang', 'like', "%{$search}%")))
            ->when($jenisIds !== [], fn ($q) => $q->whereIn('jenis_id', $jenisIds))
            ->when($kategoriIds !== [], fn ($q) => $q->whereIn('kategori_id', $kategoriIds))
            ->orderBy('nama_barang')
            ->paginate(18)
            ->withQueryString();

        // Panel filter: Jenis + Kategori (tanpa angka count — polos)
        $filterGroup = fn (string $key, string $title, string $relation, string $labelColumn) => [
            'key' => $key,
            'title' => $title,
            'options' => $relation::query()
                ->orderBy($labelColumn)
                ->get()
                ->map(fn ($row) => [
                    'id' => $row->id,
                    'label' => $row->{$labelColumn},
                ])
                ->all(),
        ];

        // Katalog mahasiswa menampilkan stok yang bisa dipinjam (fisik - dipesan),
        // bukan stok fisik mentah, agar tidak menawarkan unit yang sudah
        // dialokasikan ke peminjaman yang disetujui tetapi belum diserahkan.
        // Untuk alat, stok bekas ikut dijumlahkan sehingga peminjam tetap
        // melihat satu angka ketersediaan tanpa label baru/bekas.
        $items = $barangs->getCollection()->values();
        $ids = $items->pluck('id')->all();
        $dipesanSistem = $this->stokKetersediaan->dipesanMap($ids);
        $dipesanBekas = $this->stokKetersediaan->dipesanBekasMap($ids);
        $stokBekas = $this->stokBekasService->mapJumlah($ids);

        $items->each(function (Barang $barang) use ($dipesanSistem, $dipesanBekas, $stokBekas): void {
            $tersedia = max(0, (int) $barang->stok - (int) ($dipesanSistem[$barang->id] ?? 0));

            if ($this->stokBekasService->isAlat($barang)) {
                $tersedia += max(
                    0,
                    (int) ($stokBekas[$barang->id] ?? 0) - (int) ($dipesanBekas[$barang->id] ?? 0),
                );
            }

            $barang->setAttribute('stok', $tersedia);
        });

        return Inertia::render('User/AlatBahan/Main/index', [
            'barangs' => $items,
            'barangMeta' => $this->paginatorMeta($barangs),
            'filterGroups' => [
                $filterGroup('jenis', 'Jenis', JenisBarang::class, 'nama_jenis'),
                $filterGroup('kategori', 'Kategori', Kategori::class, 'nama_kategori'),
            ],
            'jumlahBarang' => Barang::count(),
            'hasSurat' => $hasSurat,
        ]);
    }

    public function profil(): Response
    {
        return Inertia::render('User/Profil/Profil', [
            'user' => Auth::user(),
        ]);
    }

    public function updateProfil(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = Auth::user();

        // Identitas login (Email) hanya dapat diubah dosen; mahasiswa terabaikan.
        // Kosong di-merge sebagai null agar aturan `nullable` melewatinya.
        $identitas = mb_strtolower(trim((string) $request->input('identitas')));
        $request->merge(['identitas' => $identitas === '' ? null : $identitas]);

        $emailSekarang = mb_strtolower(trim((string) $user->email));

        $rules = [
            'foto_profil' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => [
                'nullable',
                'string',
                'confirmed',
                'max:72',
                Password::min(8)->mixedCase()->numbers(),
            ],
        ];

        if ($user instanceof Dosen) {
            $rules['identitas'] = [
                'nullable',
                'string',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($emailSekarang) {
                    $email = mb_strtolower(trim((string) $value));

                    // Kosong = tidak diubah; email yang sama tidak dianggap bentrok.
                    if ($email === '' || $email === $emailSekarang) {
                        return;
                    }

                    if (EmailAkun::dipakaiAkunLain($email)) {
                        $fail('Email sudah dipakai akun lain.');
                    }
                },
            ];
        }

        $validated = $request->validate($rules, [
            'foto_profil.image' => 'File harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto harus JPG dan PNG.',
            'foto_profil.max' => 'Ukuran foto maksimal 5 MB.',
            'foto_profil.uploaded' => 'Foto gagal diunggah. Kemungkinan ukuran melebihi batas server; coba perkecil fotonya.',
            'identitas.email' => 'Format Email tidak valid.',
            'current_password.required_with' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung minimal 1 angka.',
        ]);

        $identitasBerubah = $user instanceof Dosen
            && ! empty($validated['identitas'])
            && $validated['identitas'] !== $emailSekarang;

        if ($identitasBerubah) {
            $user->email = $validated['identitas'];
        }

        if ($request->hasFile('foto_profil')) {
            if ($user->foto_profil) {
                Storage::disk('public')->delete(str_replace('storage/', '', $user->foto_profil));
            }

            $path = $request->file('foto_profil')->storeAs(
                'profil',
                $user->id.'.'.$request->file('foto_profil')->extension(),
                'public',
            );

            $user->foto_profil = '/storage/'.$path;
        } elseif ($request->boolean('hapus_foto') && $user->foto_profil) {
            Storage::disk('public')->delete(str_replace('storage/', '', $user->foto_profil));
            $user->foto_profil = null;
        }

        $passwordChanged = ! empty($validated['password']);

        if ($passwordChanged) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        if ($passwordChanged) {
            Auth::logoutOtherDevices($validated['password']);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function ajukanPeminjaman(): RedirectResponse|Response
    {
        $user = Auth::user();

        $hasSurat = $user->suratSignatures()
            ->where('jenis_surat', 'surat_bebas_laboratorium')
            ->exists();

        if ($hasSurat) {
            return redirect()
                ->route($user->routePrefix().'.alat-bahan')
                ->with('warning', 'Anda sudah bebas laboratorium dan tidak dapat membuat peminjaman baru.');
        }

        return Inertia::render('User/AlatBahan/Ajukan/index');
    }

    public function storePeminjaman(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tujuan' => ['required', 'in:praktikum,penelitian,workshop'],
            'tanggal_pinjam' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_rencana_kembali' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['required', 'exists:barangs,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'file_pendukung' => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
            'catatan' => [
                'required',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $bersih = trim((string) $value);

                    if ($bersih === '') {
                        $fail('Keperluan wajib di isi.');

                        return;
                    }

                    if (count(preg_split('/\s+/', $bersih)) > 50) {
                        $fail('Keperluan maksimal 50 kata.');
                    }
                },
            ],
        ], [
            'catatan.required' => 'Keperluan wajib di isi.',
            'tanggal_pinjam.after_or_equal' => 'Tanggal peminjaman tidak boleh sebelum hari ini.',
            'file_pendukung.mimes' => 'File pendukung harus berformat PDF.',
            'file_pendukung.max' => 'Ukuran file pendukung maksimal 2 MB.',
        ]);

        $this->peminjamanService->cekBatasTanggal($validated);

        $user = Auth::user();

        $hasSurat = $user->suratSignatures()
            ->where('jenis_surat', 'surat_bebas_laboratorium')
            ->exists();

        if ($hasSurat) {
            throw ValidationException::withMessages([
                'items' => 'Anda sudah memiliki surat bebas laboratorium dan tidak dapat membuat peminjaman baru.',
            ]);
        }

        $this->peminjamanService->ajukan($validated, $user, $request->file('file_pendukung'));

        return redirect()
            ->route($user->routePrefix().'.riwayat')
            ->with('success', 'Pengajuan peminjaman berhasil dikirim. Menunggu verifikasi admin.');
    }

    /**
     * Kirim file pendukung (PDF) milik pengajuan milik pengguna yang login.
     * File disimpan di disk privat sehingga hanya bisa diakses lewat rute ini.
     */
    public function filePendukung(Peminjaman $peminjaman)
    {
        if (! Auth::user()->milik($peminjaman->user_type, $peminjaman->user_id)) {
            abort(404);
        }

        if (! $peminjaman->file_pendukung || ! Storage::disk('local')->exists($peminjaman->file_pendukung)) {
            abort(404);
        }

        return Storage::disk('local')->response($peminjaman->file_pendukung);
    }

    /**
     * Ubah tanggal pengajuan yang masih menunggu. Dipakai ketika tanggal
     * pinjam sudah lewat sebelum admin menyetujui pengajuan.
     */
    public function ubahTanggal(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        if (! Auth::user()->milik($peminjaman->user_type, $peminjaman->user_id)) {
            abort(404);
        }

        if ($peminjaman->status !== 'menunggu') {
            return back()->with('error', 'Pengajuan sudah diproses admin dan tidak bisa diubah.');
        }

        $validated = $request->validate([
            'tanggal_pinjam' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_rencana_kembali' => ['required', 'date'],
        ], [
            'tanggal_pinjam.after_or_equal' => 'Tanggal peminjaman tidak boleh sebelum hari ini.',
        ]);

        // Praktikum selalu sehari: tanggal kembali mengikuti tanggal pinjam.
        // Penelitian dan Workshop boleh multi-hari.
        if ($peminjaman->tujuan === 'praktikum') {
            $validated['tanggal_rencana_kembali'] = $validated['tanggal_pinjam'];
        }

        $validated['tujuan'] = $peminjaman->tujuan;
        $this->peminjamanService->cekBatasTanggal($validated);

        // Klaim atomik: hanya pengajuan "menunggu" yang boleh diubah.
        $berubah = Peminjaman::whereKey($peminjaman->id)
            ->where('status', 'menunggu')
            ->update([
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_rencana_kembali' => $validated['tanggal_rencana_kembali'],
                'updated_at' => now(),
            ]);

        if ($berubah === 0) {
            return back()->with('error', 'Pengajuan sudah diproses admin dan tidak bisa diubah.');
        }

        safeBroadcastTransactions('Peminjaman', 'updated');

        return back()->with('success', 'Tanggal peminjaman berhasil diperbarui.');
    }

    public function batalkanPeminjaman(Peminjaman $peminjaman): RedirectResponse
    {
        if (! Auth::user()->milik($peminjaman->user_type, $peminjaman->user_id)) {
            abort(404);
        }

        // Klaim atomik: hanya pengajuan yang masih "menunggu" yang boleh
        // dibatalkan. Bila admin sudah menyetujui/menolak lebih dulu,
        // update tidak mengenai baris apa pun dan permintaan ditolak.
        DB::transaction(function () use ($peminjaman) {
            $berubah = Peminjaman::whereKey($peminjaman->id)
                ->where('status', 'menunggu')
                ->update([
                    'status' => 'dibatalkan',
                    'updated_at' => now(),
                ]);

            if ($berubah === 0) {
                throw ValidationException::withMessages([
                    'pembatalan' => 'Pengajuan sudah diverifikasi atau diproses sehingga tidak dapat dibatalkan.',
                ]);
            }

            PeminjamanDetail::where('peminjaman_id', $peminjaman->id)
                ->where('status', 'menunggu')
                ->update([
                    'status' => 'dibatalkan',
                    'updated_at' => now(),
                ]);
        }, 3);

        safeBroadcastTransactions('Peminjaman', 'updated');
        safeBroadcastStatusPeminjaman(
            (int) $peminjaman->id,
            (string) $peminjaman->user_type,
            (int) $peminjaman->user_id,
            'dibatalkan',
        );

        return back()->with('success', 'Pengajuan peminjaman dibatalkan.');
    }

    public function riwayat(): Response
    {
        $user = Auth::user();

        $peminjamans = Peminjaman::with(['user', 'details.barang.satuan', 'details.barang.jenis'])
            ->withCount('details as jumlah_item')
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('User/RiwayatPinjaman/Main/index', [
            'peminjamans' => $peminjamans->getCollection()->values(),
            'riwayatMeta' => $this->paginatorMeta($peminjamans),
        ]);
    }

    public function riwayatShow(Peminjaman $peminjaman): Response
    {
        if (! Auth::user()->milik($peminjaman->user_type, $peminjaman->user_id)) {
            abort(404);
        }

        return Inertia::render('User/RiwayatPinjaman/Detail/index', [
            'peminjaman' => $peminjaman
                ->loadCount('details as jumlah_item')
                ->load([
                    'user',
                    'admin',
                    'details.barang.jenis',
                    'details.barang.satuan',
                ]),
        ]);
    }

    public function ajukanPengembalian(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        if (! Auth::user()->milik($peminjaman->user_type, $peminjaman->user_id)) {
            abort(404);
        }

        // Urutan lock: header → details (konsisten dengan aksi admin).
        // ValidationException di dalam transaksi = rollback otomatis.
        DB::transaction(function () use ($peminjaman) {
            // Klaim atomik header: hanya "disetujui"/"dipinjam" yang boleh berubah.
            $berubahHeader = Peminjaman::whereKey($peminjaman->id)
                ->whereIn('status', ['disetujui', 'dipinjam'])
                ->update([
                    'status' => 'menunggu_pengembalian',
                    'updated_at' => now(),
                ]);

            if ($berubahHeader === 0) {
                throw ValidationException::withMessages([
                    'items' => 'Tidak ada barang yang dapat diajukan pengembalian saat ini.',
                ]);
            }

            // Klaim atomik details: hanya "dipinjam" yang berubah.
            $berubahDetails = PeminjamanDetail::where('peminjaman_id', $peminjaman->id)
                ->where('status', 'dipinjam')
                ->update([
                    'status' => 'menunggu_pengembalian',
                    'updated_at' => now(),
                ]);

            if ($berubahDetails === 0) {
                // Rollback juga mengembalikan status header ke semula.
                throw ValidationException::withMessages([
                    'items' => 'Tidak ada barang yang sedang dipinjam.',
                ]);
            }
        }, 3);

        // Query-builder update tidak memicu observer, jadi broadcast manual.
        safeBroadcastTransactions('Peminjaman', 'updated');
        safeBroadcastStatusPeminjaman(
            (int) $peminjaman->id,
            (string) $peminjaman->user_type,
            (int) $peminjaman->user_id,
            'menunggu_pengembalian',
        );

        return back()->with('success', 'Pengajuan pengembalian dikirim. Menunggu konfirmasi admin.');
    }
}
