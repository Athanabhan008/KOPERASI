<?php

namespace App\Http\Controllers;

use App\Models\ResignationRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AnggotaController extends Controller
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $query = User::query();

            if ($search = $request->get('search')) {
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhere('nik', 'like', "%{$search}%");
                });
            }

            if (($status = $request->get('status')) && $status !== 'ALL') {
                $query->where('status', $status);
            }

            $users = $query->orderByDesc('id')->get();

            return response()->json([
                'data' => $users->map(fn ($u) => [
                    'id' => $u->id,
                    'full_name' => $u->full_name,
                    'nik' => $u->nik,
                    'username' => $u->username,
                    'role' => $u->role,
                    'phone' => $u->phone,
                    'address' => $u->address,
                    'status' => $u->status,
                ]),
            ]);
        }

        $resignations = ResignationRequest::with('user')->latest()->take(10)->get();

        return view('anggota.index', compact('resignations'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['password'] = Hash::make($data['password']);
        $data['status'] = 'Aktif';

        User::create($data);

        return $this->ajaxSuccess($request, 'Anggota baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validateData($request, $user->id);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return $this->ajaxSuccess($request, 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        $user->delete();

        return $this->ajaxSuccess($request, 'Anggota berhasil dihapus.');
    }

    public function toggleStatus(Request $request, User $user)
    {
        $user->update([
            'status' => $user->status === 'Aktif' ? 'Non-Aktif' : 'Aktif',
        ]);

        return $this->ajaxSuccess($request, 'Status anggota berhasil diubah.', ['status' => $user->status]);
    }

    private function validateData(Request $request, $ignoreId = null): array
    {
        return $request->validate([
            'nik' => ['nullable', 'string', 'max:32'],
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,' . $ignoreId],
            'password' => [$ignoreId ? 'nullable' : 'required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string'],
            'role' => ['required', 'in:Anggota,Teller / Kasir,Merchant,Super Admin'],
        ]);
    }
}
