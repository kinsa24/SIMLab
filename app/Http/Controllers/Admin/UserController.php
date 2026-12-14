<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDosenUserRequest;
use App\Http\Requests\Admin\StoreLaboranUserRequest;
use App\Http\Requests\Admin\StoreMahasiswaUserRequest;
use App\Http\Requests\Admin\UpdateDosenUserRequest;
use App\Http\Requests\Admin\UpdateLaboranUserRequest;
use App\Http\Requests\Admin\UpdateMahasiswaUserRequest;
use App\Models\Admin\Feedback;
use App\Models\Dosen;
use App\Models\Laboran;
use App\Models\Mahasiswa;
use App\Models\SuratSignature;
use App\Support\LoginThrottle;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Kelola User (pola FAQ): halaman terpisah per role —
     * mahasiswa (create + edit oleh admin; registrasi mandiri tetap ada),
     * dosen, dan laboran (create + edit oleh admin).
     */
    public function mahasiswaIndex(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $users = Mahasiswa::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('nama_lengkap', 'like', "%{$q}%")
                ->orWhere('identifier', 'like', "%{$q}%")))
            // status=aktif|bebas_lab — dihitung dari keberadaan surat bebas lab
            ->when(in_array($status, ['aktif', 'bebas_lab'], true), fn ($query) => $query
                ->when($status === 'aktif',
                    fn ($w) => $w->whereDoesntHave('suratBebasLab'),
                    fn ($w) => $w->whereHas('suratBebasLab')))
            ->withExists('suratBebasLab')
            // Terbaru di atas: mahasiswa baru regis langsung terlihat petugas.
            // Perubahan status (mis. jadi Bebas Lab) tidak memindahkan baris.
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/User/Mahasiswa/index', [
            'users' => $users->items(),
            'userMeta' => $this->paginatorMeta($users),
            'prodis' => array_values(config('prodi.prodi')),
        ]);
    }

    public function mahasiswaStore(StoreMahasiswaUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $mahasiswa = Mahasiswa::create([
            'identifier' => $validated['identifier'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'prodi' => $validated['prodi'],
            'password' => $validated['password'],
            'is_active' => true,
            // Dibuat admin: langsung dianggap terverifikasi.
            'email_verified_at' => now(),
        ]);

        // Daftar Kelola User di layar admin lain ikut segar realtime.
        safeBroadcastUserChanged('created');

        return redirect()->back()->with(
            'success',
            "Akun mahasiswa \"{$mahasiswa->nama_lengkap}\" berhasil dibuat."
        );
    }

    public function mahasiswaUpdate(UpdateMahasiswaUserRequest $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $data = $request->validated();

        // no_hp & alamat baru boleh dikoreksi admin setelah surat bebas lab
        // terbit. Sebelum itu nilainya milik input mahasiswa saat finalisasi.
        if (! $mahasiswa->suratBebasLab()->exists()) {
            unset($data['no_hp'], $data['alamat']);
        }

        DB::transaction(function () use ($data, $mahasiswa) {
            $mahasiswa->update($data);

            // Surat bebas lab menyimpan salinan nama, NIM, alamat, dan kontak
            // saat diterbitkan (snapshot). Samakan snapshot dengan data
            // terbaru supaya surat yang sudah terbit ikut benar tanpa perlu
            // diterbitkan ulang. Token, status, dan tanggal tetap.
            $mahasiswa->suratSignatures()
                ->where('jenis_surat', 'surat_bebas_laboratorium')
                ->get()
                ->each(function (SuratSignature $surat) use ($mahasiswa) {
                    $detail = (array) ($surat->detail ?? []);

                    $snapshotBaru = [
                        ...$detail,
                        'nama_lengkap' => $mahasiswa->nama_lengkap,
                        'identifier' => $mahasiswa->identifier,
                        'alamat' => $mahasiswa->alamat,
                        'no_hp' => $mahasiswa->no_hp,
                    ];

                    if ($snapshotBaru == $detail) {
                        return;
                    }

                    $surat->update(['detail' => $snapshotBaru]);
                });
        });

        // Layar user terkait (mis. profil) dan admin lain ikut segar realtime.
        safeBroadcastUserChanged('updated', $mahasiswa->getMorphClass(), $mahasiswa->id);

        return redirect()->back()->with(
            'success',
            "Akun mahasiswa \"{$mahasiswa->nama_lengkap}\" berhasil diperbarui."
        );
    }

    /**
     * Hapus akun mahasiswa beserta seluruh data terkait (hard delete).
     *
     * Diblokir bila masih ada peminjaman yang belum selesai agar riwayat
     * peminjaman tidak kehilangan pemilik dan stok tidak rusak. Surat bebas
     * lab ikut terhapus, sehingga QR verifikasi yang sudah dibagikan tidak
     * berlaku lagi.
     */
    public function mahasiswaDestroy(Mahasiswa $mahasiswa): RedirectResponse
    {
        $pinjamanAktif = $mahasiswa->peminjamans()
            ->whereNotIn('status', ['selesai', 'ditolak', 'dibatalkan'])
            ->count();

        if ($pinjamanAktif > 0) {
            return back()->with(
                'error',
                "Akun mahasiswa \"{$mahasiswa->nama_lengkap}\" tidak dapat dihapus karena masih memiliki {$pinjamanAktif} peminjaman yang belum selesai."
            );
        }

        $nama = $mahasiswa->nama_lengkap;
        $identifier = $mahasiswa->identifier;
        $fotoProfil = $mahasiswa->foto_profil;
        $filePendukung = $mahasiswa->peminjamans()
            ->whereNotNull('file_pendukung')
            ->pluck('file_pendukung')
            ->all();

        $fotoRequestBarang = $mahasiswa->requestBarangs()
            ->whereNotNull('foto')
            ->pluck('foto')
            ->all();

        DB::transaction(function () use ($mahasiswa) {
            // Relasi memakai kolom polymorphic tanpa foreign key ke
            // `mahasiswas`, jadi setiap tabel harus dihapus eksplisit.
            $mahasiswa->suratSignatures()->delete();
            $mahasiswa->peminjamans()->delete(); // detail ikut cascade
            $mahasiswa->requestBarangs()->delete();
            $mahasiswa->passwordOtps()->delete();

            Feedback::query()
                ->where('user_type', $mahasiswa->getMorphClass())
                ->where('user_id', $mahasiswa->id)
                ->delete(); // jawaban feedback ikut cascade

            $mahasiswa->delete();
        });

        // File baru dihapus setelah commit: bila transaksi gagal, file tetap
        // ada dan data tidak setengah hilang.
        if ($fotoProfil) {
            Storage::disk('public')->delete(ltrim(str_replace('storage/', '', $fotoProfil), '/'));
        }

        foreach ($filePendukung as $path) {
            Storage::disk('local')->delete($path);
        }

        foreach ($fotoRequestBarang as $path) {
            Storage::disk('local')->delete($path);
        }

        // Bersihkan lockout login agar NIM yang sama bisa dipakai registrasi
        // ulang tanpa terkena sisa percobaan gagal.
        LoginThrottle::forget($identifier);

        safeBroadcastUserChanged('deleted', $mahasiswa->getMorphClass(), $mahasiswa->id);

        return back()->with(
            'success',
            "Akun mahasiswa \"{$nama}\" beserta seluruh datanya berhasil dihapus."
        );
    }

    /**
     * Reset password mahasiswa ke sandi sementara acak.
     * Password hanya dikirim sekali lewat respons JSON (tidak disimpan).
     */
    public function mahasiswaResetPassword(Mahasiswa $mahasiswa): JsonResponse
    {
        return $this->resetPassword($mahasiswa);
    }

    public function dosenIndex(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $users = Dosen::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('nama_lengkap', 'like', "%{$q}%")
                ->orWhere('identifier', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")))
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/User/Dosen/index', [
            'users' => $users->items(),
            'userMeta' => $this->paginatorMeta($users),
        ]);
    }

    public function dosenStore(StoreDosenUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Dosen::create([
            'identifier' => $validated['identifier'],
            'email' => $validated['email'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        safeBroadcastUserChanged('created');

        return redirect()->back()->with(
            'success',
            "Akun dosen \"{$validated['nama_lengkap']}\" berhasil dibuat."
        );
    }

    public function dosenUpdate(UpdateDosenUserRequest $request, Dosen $dosen): RedirectResponse
    {
        $dosen->update($request->validated());

        safeBroadcastUserChanged('updated', $dosen->getMorphClass(), $dosen->id);

        return redirect()->back()->with(
            'success',
            "Akun dosen \"{$dosen->nama_lengkap}\" berhasil diperbarui."
        );
    }

    /**
     * Reset password dosen ke sandi sementara acak.
     * Password hanya dikirim sekali lewat respons JSON (tidak disimpan).
     */
    public function dosenResetPassword(Dosen $dosen): JsonResponse
    {
        return $this->resetPassword($dosen);
    }

    public function laboranIndex(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $users = Laboran::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('nama_lengkap', 'like', "%{$q}%")
                ->orWhere('username', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")))
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/User/Laboran/index', [
            'users' => $users->items(),
            'userMeta' => $this->paginatorMeta($users),
        ]);
    }

    public function laboranStore(StoreLaboranUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $laboran = Laboran::create([
            'username' => $validated['username'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        // Daftar Kelola User di layar admin lain ikut segar realtime.
        safeBroadcastUserChanged('created');

        return redirect()->back()->with(
            'success',
            "Akun laboran \"{$laboran->nama_lengkap}\" berhasil dibuat."
        );
    }

    public function laboranUpdate(UpdateLaboranUserRequest $request, Laboran $laboran): RedirectResponse
    {
        $validated = $request->validated();

        $laboran->update([
            'username' => $validated['username'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
        ]);

        safeBroadcastUserChanged('updated');

        return redirect()->back()->with(
            'success',
            "Akun laboran \"{$laboran->nama_lengkap}\" berhasil diperbarui."
        );
    }

    /**
     * Reset password laboran ke sandi sementara acak.
     * Password hanya dikirim sekali lewat respons JSON (tidak disimpan).
     */
    public function laboranResetPassword(Laboran $laboran): JsonResponse
    {
        return $this->resetPassword($laboran);
    }

    /**
     * Ganti password akun dengan sandi sementara acak.
     *
     * Respons JSON dipakai (bukan flash Inertia) agar password sementara
     * tidak ikut tersimpan di props halaman maupun history browser.
     */
    private function resetPassword(Authenticatable $user): JsonResponse
    {
        $password = $this->buatPasswordSementara();

        // Cast "hashed" pada model Pengguna otomatis meng-hash nilai ini.
        $user->password = $password;
        // Rotasi remember token agar cookie "remember me" lama tidak berlaku.
        $user->remember_token = Str::random(60);
        $user->save();

        // Mahasiswa login dengan NIM; dosen dengan email (NIP dicadangkan).
        // Bersihkan keduanya agar lockout akibat salah password tidak
        // menghalangi percobaan login berikutnya.
        LoginThrottle::forget(...array_filter([$user->identifier, $user->email]));

        safeBroadcastUserChanged('updated', $user->getMorphClass(), $user->id);

        return response()->json([
            'message' => "Password akun \"{$user->nama_lengkap}\" berhasil direset.",
            'password' => $password,
        ]);
    }

    /**
     * Sandi acak 12 karakter tanpa huruf/angka ambigu (0/O, 1/l/I)
     * agar mudah dibaca dan diketik ulang, tetap memuat huruf besar,
     * huruf kecil, dan angka (memenuhi aturan password aplikasi).
     */
    private function buatPasswordSementara(int $panjang = 12): string
    {
        $hurufBesar = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $hurufKecil = 'abcdefghijkmnopqrstuvwxyz';
        $angka = '23456789';
        $semua = $hurufBesar.$hurufKecil.$angka;

        $pilih = static fn (string $set): string => $set[random_int(0, strlen($set) - 1)];

        $karakter = [
            $pilih($hurufBesar),
            $pilih($hurufKecil),
            $pilih($angka),
        ];

        for ($i = count($karakter); $i < $panjang; $i++) {
            $karakter[] = $pilih($semua);
        }

        // Fisher-Yates: posisi karakter wajib tidak selalu di awal.
        for ($i = count($karakter) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$karakter[$i], $karakter[$j]] = [$karakter[$j], $karakter[$i]];
        }

        return implode('', $karakter);
    }
}
