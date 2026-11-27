<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'tanggal_pinjam' => ['required', 'date_format:Y-m-d'],
            'tanggal_kembali' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_pinjam'],
            'status' => ['sometimes', Rule::in(['Dipinjam', 'Dikembalikan'])],
        ];
    }

    public function messages(): array
    {
        return [
            'book_id.required' => 'Buku wajib dipilih.',
            'book_id.integer' => 'ID buku harus berupa angka.',
            'book_id.exists' => 'Buku tidak ditemukan.',
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'tanggal_pinjam.date_format' => 'Tanggal pinjam harus berformat YYYY-MM-DD.',
            'tanggal_kembali.date_format' => 'Tanggal kembali harus berformat YYYY-MM-DD.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'status.in' => 'Status harus Dipinjam atau Dikembalikan.',
        ];
    }
}
