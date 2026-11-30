<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nama_satuan
 * @property-read Collection<int, Barang> $barangs
 */
class Satuan extends Model
{
    protected $fillable = ['nama_satuan'];

    public function barangs()
    {
        return $this->hasMany(Barang::class, 'satuan_id');
    }
}
