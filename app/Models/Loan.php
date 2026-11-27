<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $fillable = [
        'book_id',
        'user_id',
        'tanggal_pinjam',
        'tanggal_kembali',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'book_id' => 'integer',
            'user_id' => 'integer',
            'tanggal_pinjam' => 'date:Y-m-d',
            'tanggal_kembali' => 'date:Y-m-d',
        ];
    }

    // Relasi Loan dengan Book
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    // Relasi Loan dengan User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
