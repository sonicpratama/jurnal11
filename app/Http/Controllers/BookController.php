<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    // GET /api/books - Semua buku (publik)
    public function index(): JsonResponse
    {
        return response()->json(Book::latest()->get());
    }

    // GET /api/books/{id} - Detail satu buku (publik)
    public function show(int|string $id): JsonResponse
    {
        return response()->json($this->findBook($id));
    }

    // POST /api/books - Tambah buku (boleh dengan sampul)
    public function store(StoreBookRequest $request): JsonResponse
    {
        $data = $request->safe()->only([
            'judul', 'penulis', 'penerbit', 'tahun_terbit', 'stok',
        ]);

        // Jika ada sampul, simpan ke storage/app/private/covers
        if ($request->hasFile('cover')) {
            $data['cover'] = $this->storeCover($request->file('cover'));
        }

        $book = Book::create($data);

        return response()->json($book, 201);
    }

    // PATCH /api/books/{id} - Ubah buku
    // Jika mengirim sampul, gunakan POST + field _method=PATCH (form-data)
    public function update(UpdateBookRequest $request, int|string $id): JsonResponse
    {
        $book = $this->findBook($id);
        $coverLama = $book->cover;

        $data = $request->safe()->only([
            'judul', 'penulis', 'penerbit', 'tahun_terbit', 'stok',
        ]);

        if ($request->hasFile('cover')) {
            $data['cover'] = $this->storeCover($request->file('cover'));
        }

        $book->update($data);

        // Sampul lama dihapus setelah data baru berhasil disimpan
        if ($request->hasFile('cover')) {
            $this->deleteCover($coverLama);
        }

        return response()->json($book);
    }

    // DELETE /api/books/{id} - Hapus buku beserta sampulnya
    public function destroy(int|string $id): JsonResponse
    {
        $book = $this->findBook($id);

        // Buku yang punya riwayat peminjaman tidak boleh dihapus
        if ($book->loans()->exists()) {
            return response()->json([
                'message' => 'Buku tidak dapat dihapus karena memiliki riwayat peminjaman',
            ], 409);
        }

        $this->deleteCover($book->cover);
        $book->delete();

        return response()->json([
            'message' => 'Buku berhasil dihapus',
        ]);
    }

    // GET /api/books/{id}/cover - Membuka sampul buku (publik)
    public function cover(int|string $id): StreamedResponse
    {
        $book = $this->findBook($id);

        if (! $book->cover || ! Storage::disk('local')->exists($book->cover)) {
            abort(404, 'Sampul tidak ditemukan');
        }

        // Inline = gambar langsung tampil di browser / Postman
        return Storage::disk('local')->response($book->cover, null, [], 'inline');
    }

    // Simpan sampul ke folder private covers, kembalikan path-nya
    private function storeCover(UploadedFile $file): string
    {
        return $file->store('covers', 'local');
    }

    // Hapus file sampul dari storage (jika ada)
    private function deleteCover(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    // Mencari buku, jika tidak ada kirim 404
    private function findBook(int|string $id): Book
    {
        $book = Book::find($id);

        if (! $book) {
            abort(404, 'Buku tidak ditemukan');
        }

        return $book;
    }
}
