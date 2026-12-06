<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $pengadaan_id
 * @property int $barang_id
 * @property int $jumlah
 * @property string|null $keterangan
 * @property-read Pengadaan $pengadaan
 * @property-read Barang $barang
 */
class BarangMasuk extends Model
{
    protected $fillable = ['pengadaan_id', 'barang_id', 'jumlah', 'keterangan'];

    public function pengadaan()
    {
        return $this->belongsTo(Pengadaan::class);
    }

    public function barang()
    {
        // Riwayat pengadaan tetap menampilkan barang yang sudah diarsipkan.
        return $this->belongsTo(Barang::class)->withTrashed();
    }
}
