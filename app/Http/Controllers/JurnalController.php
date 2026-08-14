<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class JurnalController extends Controller
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $query = Transaction::with(['user', 'actor', 'savingsType']);

            if (($type = $request->get('type')) && $type !== 'ALL') {
                $query->where('type', $type);
            }

            $transactions = $query->latest()->take(200)->get();

            return response()->json([
                'data' => $transactions->map(fn ($t) => [
                    'id' => $t->id,
                    'created_at' => $t->created_at->format('d/m/Y H:i'),
                    'title' => $t->title,
                    'category' => $t->category,
                    'type' => $t->type,
                    'amount' => (float) $t->amount,
                ]),
            ]);
        }

        $categories = Category::orderBy('name')->get();

        return view('jurnal.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:IN,OUT'],
            'category' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        Transaction::create([
            'type' => $data['type'],
            'category' => $data['category'],
            'title' => $data['title'],
            'amount' => $data['amount'],
            'notes' => $data['notes'] ?? null,
            'actor_id' => Auth::id(),
            'actor_name' => Auth::user()->full_name,
            'receipt_code' => 'JRN-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4)),
        ]);

        return $this->ajaxSuccess($request, 'Transaksi manual berhasil dicatat.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', 'unique:categories,name']]);
        $category = Category::create($data);

        return $this->ajaxSuccess($request, 'Kategori baru berhasil ditambahkan.', ['category' => $category]);
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        $transaction->delete();

        return $this->ajaxSuccess($request, 'Transaksi berhasil dihapus.');
    }
}
