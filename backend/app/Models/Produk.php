<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'produks';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'sku',
        'nama',
        'kategori',
        'harga',
        'stok',
        'diskon_persen',
        'deskripsi',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'harga' => 'decimal:2',
        'stok' => 'integer',
        'diskon_persen' => 'integer',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'harga_akhir',
    ];

    public function getHargaAkhirAttribute(): float
    {
        $harga = (float) $this->harga;
        $diskon = (int) ($this->diskon_persen ?? 0);

        return round($harga * (100 - $diskon) / 100, 2);
    }
}
