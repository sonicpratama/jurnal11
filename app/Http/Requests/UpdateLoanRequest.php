<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tanggalKembali = ['nullable', 'date_format:Y-m-d'];

        // Bandingkan dengan tanggal pinjam hanya jika tanggal pinjam ikut dikirim
        if ($this->filled('tanggal_pinjam')) {
            $tanggalKembali[] = 'after_or_equal:tanggal_pinjam';
        }

        return [
            'book_id' => ['sometimes', 'required', 'integer', 'exists:books,id'],
            'tanggal_pinjam' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'tanggal_kembali' => $tanggalKembali,
            'status' => ['sometimes', 'required', Rule::in(['Dipinjam', 'Dikembalikan'])],
        ];
    }

    public function messages(): array
    {
        return [
            'book_id.required' => 'Buku tidak boleh kosong.',
            'book_id.integer' => 'ID buku harus berupa angka.',
            'book_id.exists' => 'Buku tidak ditemukan.',
            'tanggal_pinjam.required' => 'Tanggal pinjam tidak boleh kosong.',
            'tanggal_pinjam.date_format' => 'Tanggal pinjam harus berformat YYYY-MM-DD.',
            'tanggal_kembali.date_format' => 'Tanggal kembali harus berformat YYYY-MM-DD.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'status.required' => 'Status tidak boleh kosong.',
            'status.in' => 'Status harus Dipinjam atau Dikembalikan.',
        ];
    }
}
