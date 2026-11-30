<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePenandatanganSuratRequest;
use App\Models\Admin\Penandatangan;
use App\Services\FormulirPeminjamanPdf;
use App\Services\PengadaanBastPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PenandatanganSuratController extends Controller
{
    public function __construct(
        private readonly PengadaanBastPdf $pengadaanBastPdf,
        private readonly FormulirPeminjamanPdf $formulirPeminjamanPdf,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/PenandatanganSurat/index', [
            'jenisSurat' => $this->jenisSuratPayload(),
            'csrfToken' => csrf_token(),
        ]);
    }

    public function update(UpdatePenandatanganSuratRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $jenisSurat = $validated['jenis_surat'];
        $slots = collect($validated['slots'])->keyBy('tipe');
        $slotConfig = config("penandatangan.jenis_surat.{$jenisSurat}.slots", []);

        DB::transaction(function () use ($jenisSurat, $slots, $slotConfig) {
            foreach (array_keys($slotConfig) as $tipe) {
                $slot = $slots->get($tipe);

                if (! $slot) {
                    continue;
                }

                Penandatangan::updateOrCreate(
                    ['jenis_surat' => $jenisSurat, 'tipe' => $tipe],
                    [
                        'nama' => $slot['nama'],
                        'nip' => $slot['nip'] ?? null,
                        'jabatan' => $slot['jabatan'],
                        'alamat' => $slot['alamat'] ?? null,
                    ],
                );
            }
        });

        return back()->with(
            'success',
            'Data penandatangan '.Penandatangan::labelJenis($jenisSurat).' berhasil diperbarui.',
        );
    }

    /**
     * Preview PDF memakai data yang sedang diisi, tanpa menyimpan apa pun.
     */
    public function preview(Request $request): SymfonyResponse
    {
        $validated = $request->validate([
            'jenis_surat' => [
                'required',
                'string',
                Rule::in(array_keys(config('penandatangan.jenis_surat', []))),
            ],
            'slots' => ['required', 'array'],
            'slots.*.tipe' => ['nullable', 'string'],
            'slots.*.nama' => ['nullable', 'string', 'max:255'],
            'slots.*.nip' => ['nullable', 'string', 'max:30'],
            'slots.*.jabatan' => ['nullable', 'string', 'max:255'],
            'slots.*.alamat' => ['nullable', 'string', 'max:255'],
        ]);

        $slots = collect($validated['slots'])->keyBy('tipe');

        if ($validated['jenis_surat'] === Penandatangan::JENIS_BAST_PENGADAAN) {
            $penandatangan = collect(config('penandatangan.jenis_surat.bast_pengadaan.slots', []))
                ->mapWithKeys(fn (array $slot, string $tipe) => [
                    $tipe => [
                        'nama' => $slots->get($tipe)['nama'] ?? null,
                        'nip' => $slots->get($tipe)['nip'] ?? null,
                        'jabatan' => $slots->get($tipe)['jabatan'] ?? null,
                        'alamat' => $slots->get($tipe)['alamat'] ?? null,
                    ],
                ])
                ->all();

            return $this->pengadaanBastPdf
                ->makePreview($penandatangan)
                ->stream('preview-bast-pengadaan.pdf');
        }

        if ($validated['jenis_surat'] === Penandatangan::JENIS_FORMULIR_PEMINJAMAN) {
            $slot = $slots->get(Penandatangan::ADMIN_LABORATORIUM) ?? [];

            return $this->formulirPeminjamanPdf
                ->makePreview($slot)
                ->stream('preview-formulir-peminjaman.pdf');
        }

        $slot = $slots->get(Penandatangan::KEPALA_LABORATORIUM) ?? [];

        $qrSvg = QrCode::format('svg')->size(200)->generate(route('verifikasi.show', 'preview'));
        $qrBase64 = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);

        $pdf = Pdf::loadView('pdf.surat-bebas-lab', [
            'penandatangan_nama' => $slot['nama'] ?? '',
            'penandatangan_jabatan' => $slot['jabatan'] ?? '',
            'penandatangan_nip' => $slot['nip'] ?? null,
            'tanggal_terbit' => now()->locale('id')->translatedFormat('j M Y'),
            'detail' => [
                'nama_lengkap' => 'Nama Mahasiswa',
                'identifier' => '00000000',
                'alamat' => 'Alamat Mahasiswa',
                'no_hp' => '081234567890',
            ],
            'qr_code' => $qrBase64,
        ]);

        return $pdf->stream('preview-penandatangan-surat.pdf');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function jenisSuratPayload(): Collection
    {
        return collect(config('penandatangan.jenis_surat', []))
            ->map(function (array $definisi, string $jenis) {
                return [
                    'value' => $jenis,
                    'label' => $definisi['label'] ?? $jenis,
                    'catatan' => $definisi['catatan'] ?? null,
                    'slots' => collect($definisi['slots'] ?? [])
                        ->map(function (array $slot, string $tipe) use ($jenis) {
                            $data = Penandatangan::resolve($jenis, $tipe);

                            return [
                                'tipe' => $tipe,
                                'label' => $slot['label'] ?? $tipe,
                                'memakai_alamat' => (bool) ($slot['memakai_alamat'] ?? false),
                                'nama' => $data['nama'],
                                'nip' => $data['nip'],
                                'jabatan' => $data['jabatan'],
                                'alamat' => $data['alamat'],
                            ];
                        })
                        ->values()
                        ->all(),
                ];
            })
            ->values();
    }
}
