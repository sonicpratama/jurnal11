<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    // GET /api/loans - Semua peminjaman
    public function index(): JsonResponse
    {
        return response()->json(
            Loan::with(['book', 'user:id,name'])->latest()->get()
        );
    }

    // GET /api/loans/{id} - Detail satu peminjaman
    public function show(int|string $id): JsonResponse
    {
        return response()->json($this->findLoan($id)->load(['book', 'user:id,name']));
    }

    // POST /api/loans - Catat peminjaman baru (user diambil dari token)
    public function store(StoreLoanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status'] = $data['status'] ?? 'Dipinjam';

        $loan = $request->user()->loans()->create($data);

        return response()->json($loan->load(['book', 'user:id,name']), 201);
    }

    // PATCH /api/loans/{id} - Ubah peminjaman (hanya milik sendiri)
    public function update(UpdateLoanRequest $request, int|string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, $id);

        $loan->update($request->validated());

        return response()->json($loan->load(['book', 'user:id,name']));
    }

    // DELETE /api/loans/{id} - Hapus peminjaman (hanya milik sendiri)
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, $id);

        $loan->delete();

        return response()->json([
            'message' => 'Peminjaman berhasil dihapus',
        ]);
    }

    // Hanya pemilik peminjaman yang boleh melanjutkan, selain itu 403
    private function findOwnedLoan(Request $request, int|string $id): Loan
    {
        $loan = $this->findLoan($id);

        if ($loan->user_id != $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah peminjaman ini');
        }

        return $loan;
    }

    // Mencari peminjaman, jika tidak ada kirim 404
    private function findLoan(int|string $id): Loan
    {
        $loan = Loan::find($id);

        if (! $loan) {
            abort(404, 'Peminjaman tidak ditemukan');
        }

        return $loan;
    }
}
