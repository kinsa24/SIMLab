<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportUploadLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::create([
            'nip' => '90000004',
            'nama_lengkap' => 'Test Admin Import Limit',
            'email' => 'adminimportlimit@example.com',
            'password' => Hash::make('password'),
        ]), 'admin');
    }

    private function fileBesar(): UploadedFile
    {
        return UploadedFile::fake()->create('besar.xlsx', 5200);
    }

    public function test_preview_import_menolak_file_lebih_besar_dari_5mb(): void
    {
        $this->post(route('dataAlatBahan.import.preview'), [
            'file' => $this->fileBesar(),
        ])
            ->assertSessionHasErrors(['file']);

        $this->assertStringContainsString(
            '5120 kilobytes',
            session('errors')->first('file')
        );
    }

    public function test_parse_excel_menolak_file_lebih_besar_dari_5mb(): void
    {
        $this->post(route('pengadaan.parse-excel'), [
            'file' => $this->fileBesar(),
        ])
            ->assertSessionHasErrors(['file']);
    }

    public function test_validasi_menjadi_json_bila_datang_dari_fetch(): void
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post(route('dataAlatBahan.import.preview'), [
                'file' => $this->fileBesar(),
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['file']]);
    }

    public function test_route_import_dibatasi_throttle(): void
    {
        $file = UploadedFile::fake()->create('kecil.xlsx', 1);

        foreach (range(1, 10) as $i) {
            $this->post(route('dataAlatBahan.import.preview'), [
                'file' => $file,
            ]);
        }

        $this->post(route('dataAlatBahan.import.preview'), [
            'file' => $file,
        ])->assertStatus(429);
    }
}
