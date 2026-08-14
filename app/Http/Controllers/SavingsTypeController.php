<?php

namespace App\Http\Controllers;

use App\Models\SavingsType;
use Illuminate\Http\Request;

class SavingsTypeController extends Controller
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $savingsTypes = SavingsType::orderBy('id')->get();

            return response()->json([
                'data' => $savingsTypes->map(fn ($st) => [
                    'id' => $st->id,
                    'code' => $st->code,
                    'name' => $st->name,
                    'is_withdrawable' => $st->is_withdrawable,
                    'min_balance' => (float) $st->min_balance,
                    'description' => $st->description,
                ]),
            ]);
        }

        return view('jenis-simpanan.index');
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['code'] = $data['code'] ?: 'TYPE_' . strtoupper(uniqid());

        SavingsType::create($data);

        return $this->ajaxSuccess($request, 'Jenis simpanan baru berhasil ditambahkan.');
    }

    public function update(Request $request, SavingsType $jenisSimpanan)
    {
        $data = $this->validateData($request);
        $jenisSimpanan->update($data);

        return $this->ajaxSuccess($request, 'Jenis simpanan berhasil diperbarui.');
    }

    public function destroy(Request $request, SavingsType $jenisSimpanan)
    {
        if ($jenisSimpanan->savings()->exists()) {
            return $this->ajaxError($request, 'Tidak dapat menghapus jenis simpanan yang masih memiliki data saldo anggota.');
        }

        $jenisSimpanan->delete();

        return $this->ajaxSuccess($request, 'Jenis simpanan berhasil dihapus.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:255'],
            'is_withdrawable' => ['required', 'in:0,1'],
            'min_balance' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);
    }
}
