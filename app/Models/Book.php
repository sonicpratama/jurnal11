<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = [
        'judul',
        'penulis',
        'penerbit',
        'tahun_terbit',
        'stok',
        'cover',
    ];

    // Lokasi file di server tidak perlu dikirim ke client
    protected $hidden = [
        'cover',
    ];

    // Atribut tambahan yang ikut dikirim di JSON
    protected $appends = [
        'cover_url',
    ];

    protected function casts(): array
    {
        return [
            'tahun_terbit' => 'integer',
            'stok' => 'integer',
        ];
    }

    // Relasi Book dengan Loan
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    // URL publik untuk membuka sampul, null jika buku tidak punya sampul
    protected function coverUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->cover
                ? url("/api/books/{$this->id}/cover")
                : null
        );
    }
}
