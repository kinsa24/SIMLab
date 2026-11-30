<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memisahkan satu tabel `users` (mahasiswa + dosen dibedakan kolom role)
 * menjadi dua tabel mandiri: `mahasiswas` dan `dosens`.
 *
 * Relasi pemilik (peminjamans, request_barangs, surat_signatures,
 * password_otps) memakai kolom polymorphic `user_type` + `user_id`, dengan
 * morph alias `mahasiswa`/`dosen`. `id` akun dipertahankan saat pemindahan
 * data sehingga relasi lama tetap menunjuk baris yang benar.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private const TABEL_RELASI = [
        'peminjamans',
        'request_barangs',
        'surat_signatures',
        'password_otps',
    ];

    public function up(): void
    {
        Schema::create('mahasiswas', function (Blueprint $table) {
            $table->id();
            $table->string('identifier')->unique();
            $table->string('nama_lengkap');
            $table->string('prodi')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('no_hp')->nullable();
            $table->text('alamat')->nullable();
            $table->string('foto_profil')->nullable();
            $table->string('password');
            $table->timestamp('last_login_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('dosens', function (Blueprint $table) {
            $table->id();
            $table->string('identifier')->unique();
            $table->string('nama_lengkap');
            $table->string('email')->nullable()->unique();
            $table->string('no_hp')->nullable();
            $table->text('alamat')->nullable();
            $table->string('foto_profil')->nullable();
            $table->string('password');
            $table->timestamp('last_login_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        // Kolom polymorphic pada tabel relasi.
        foreach (self::TABEL_RELASI as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->string('user_type')->nullable()->after('user_id');
            });
        }

        // Pindahkan data lama, id dipertahankan agar relasi tidak perlu di-remap.
        $kolomMhs = [
            'id', 'identifier', 'nama_lengkap', 'prodi', 'email', 'no_hp',
            'alamat', 'foto_profil', 'password', 'last_login_at', 'is_active',
            'remember_token', 'created_at', 'updated_at',
        ];

        $kolomDosen = [
            'id', 'identifier', 'nama_lengkap', 'email', 'no_hp',
            'alamat', 'foto_profil', 'password', 'last_login_at', 'is_active',
            'remember_token', 'created_at', 'updated_at',
        ];

        DB::table('mahasiswas')->insertUsing(
            $kolomMhs,
            DB::table('users')->where('role', 'mahasiswa')->select($kolomMhs),
        );

        DB::table('dosens')->insertUsing(
            $kolomDosen,
            DB::table('users')->where('role', 'dosen')->select($kolomDosen),
        );

        // Tandai tipe pemilik tiap baris relasi berdasarkan tabel asal akun.
        foreach (self::TABEL_RELASI as $tabel) {
            DB::table($tabel)
                ->whereIn('user_id', DB::table('mahasiswas')->select('id'))
                ->update(['user_type' => 'mahasiswa']);

            DB::table($tabel)
                ->whereIn('user_id', DB::table('dosens')->select('id'))
                ->update(['user_type' => 'dosen']);
        }

        // Lepas foreign key yang menunjuk ke `users` sebelum tabelnya dibuang.
        $this->dropForeignReferencesTo('peminjamans', 'user_id', 'users');
        $this->dropForeignReferencesTo('surat_signatures', 'user_id', 'users');
        $this->dropForeignReferencesTo('request_barangs', 'user_id', 'users');
        $this->dropForeignReferencesTo('password_otps', 'user_id', 'users');

        Schema::drop('users');
    }

    public function down(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('role')->default('mahasiswa');
            $table->string('identifier')->unique();
            $table->string('nama_lengkap');
            $table->string('prodi')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('no_hp')->nullable();
            $table->text('alamat')->nullable();
            $table->string('foto_profil')->nullable();
            $table->string('password');
            $table->timestamp('last_login_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        $kolomUmum = [
            'id', 'identifier', 'nama_lengkap', 'prodi', 'email', 'no_hp',
            'alamat', 'foto_profil', 'password', 'last_login_at', 'is_active',
            'remember_token', 'created_at', 'updated_at',
        ];

        DB::table('users')->insert(
            DB::table('mahasiswas')->select($kolomUmum)->get()
                ->map(fn ($row) => (array) $row + ['role' => 'mahasiswa'])
                ->all(),
        );

        $kolomDosen = [
            'id', 'identifier', 'nama_lengkap', 'email', 'no_hp',
            'alamat', 'foto_profil', 'password', 'last_login_at', 'is_active',
            'remember_token', 'created_at', 'updated_at',
        ];

        // Setelah tabel dipisah, id mahasiswa dan dosen bisa bentrok (masing
        // masing auto-increment). Saat kembali ke satu tabel, id dosen yang
        // bentrok harus diberi id baru, lalu relasi milik dosen di-remap.
        $petaIdDosen = [];

        foreach (DB::table('dosens')->select($kolomDosen)->get() as $baris) {
            $data = (array) $baris;
            $idLama = $data['id'];
            unset($data['id']);

            $data['role'] = 'dosen';
            $data['prodi'] = null;

            $idBaru = DB::table('users')->insertGetId($data);

            if ($idBaru !== $idLama) {
                $petaIdDosen[$idLama] = $idBaru;
            }
        }

        foreach ($petaIdDosen as $idLama => $idBaru) {
            foreach (self::TABEL_RELASI as $tabel) {
                DB::table($tabel)
                    ->where('user_type', 'dosen')
                    ->where('user_id', $idLama)
                    ->update(['user_id' => $idBaru]);
            }
        }

        Schema::table('peminjamans', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('surat_signatures', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('request_barangs', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('password_otps', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        foreach (self::TABEL_RELASI as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn('user_type');
            });
        }

        Schema::drop('mahasiswas');
        Schema::drop('dosens');
    }

    /**
     * Lepas foreign key pada $kolom yang menunjuk ke $referenced.
     *
     * Di MySQL nama constraint mengikuti nama kolom saat dibuat (mis. dulu
     * `mahasiswa_id`), sehingga pencarian lewat information_schema lebih aman
     * daripada menebak nama dari kolom saat ini. SQLite diurus Laravel lewat
     * rebuild tabel.
     */
    private function dropForeignReferencesTo(string $tabel, string $kolom, string $referenced): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table($tabel, function (Blueprint $table) use ($kolom) {
                $table->dropForeign([$kolom]);
            });

            return;
        }

        $constraints = DB::select(
            'SELECT CONSTRAINT_NAME AS nama FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME = ?',
            [DB::getDatabaseName(), $tabel, $kolom, $referenced],
        );

        foreach ($constraints as $constraint) {
            DB::statement("ALTER TABLE `{$tabel}` DROP FOREIGN KEY `{$constraint->nama}`");
        }
    }
};
