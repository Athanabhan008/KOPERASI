<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use Illuminate\Http\Request;

class BusinessUnitController extends Controller
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $businessUnits = BusinessUnit::latest()->get();

            return response()->json([
                'data' => $businessUnits->map(fn ($bu) => [
                    'id' => $bu->id,
                    'name' => $bu->name,
                    'manager' => $bu->manager,
                    'category' => $bu->category,
                    'notes' => $bu->notes,
                ]),
            ]);
        }

        return view('unit-usaha.index');
    }

    public function store(Request $request)
    {
        BusinessUnit::create($this->validateData($request));

        return $this->ajaxSuccess($request, 'Unit usaha baru berhasil ditambahkan.');
    }

    public function update(Request $request, BusinessUnit $unitUsaha)
    {
        $unitUsaha->update($this->validateData($request));

        return $this->ajaxSuccess($request, 'Unit usaha berhasil diperbarui.');
    }

    public function destroy(Request $request, BusinessUnit $unitUsaha)
    {
        $unitUsaha->delete();

        return $this->ajaxSuccess($request, 'Unit usaha berhasil dihapus.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'manager' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
