<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class PengurusController extends Controller
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $boardMembers = User::where('is_board', true)->get();

            return response()->json([
                'data' => $boardMembers->map(fn ($b) => [
                    'id' => $b->id,
                    'full_name' => $b->full_name,
                    'board_position' => $b->board_position,
                    'phone' => $b->phone,
                ]),
            ]);
        }

        $activeMembers = User::where('status', 'Aktif')->where('is_board', false)->get();

        return view('pengurus.index', compact('activeMembers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'board_position' => ['required', 'string'],
        ]);

        User::where('id', $data['user_id'])->update([
            'is_board' => true,
            'board_position' => $data['board_position'],
        ]);

        return $this->ajaxSuccess($request, 'Pengurus berhasil ditambahkan.');
    }

    public function destroy(Request $request, User $user)
    {
        $user->update(['is_board' => false, 'board_position' => null]);

        return $this->ajaxSuccess($request, 'Status pengurus berhasil dicabut.');
    }
}
