<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        // Jika belum ada user sama sekali -> tampilkan wizard setup Super Admin pertama
        if (User::count() === 0) {
            return redirect()->route('setup.show');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        $request->session()->regenerate();

        if (Auth::user()->status !== 'Aktif') {
            Auth::logout();
            return back()->withErrors(['username' => 'Akun anda Non-Aktif.']);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showSetup()
    {
        if (User::count() > 0) {
            return redirect()->route('login');
        }

        return view('auth.setup');
    }

    public function setup(Request $request)
    {
        if (User::count() > 0) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:32'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string'],
        ]);

        $user = User::create([
            'full_name' => $data['full_name'],
            'nik' => $data['nik'] ?? null,
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);

        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'Sistem berhasil diinisialisasi.');
    }

    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'old_password' => ['required'],
            'new_password' => ['required', 'min:6', 'confirmed'],
        ]);

        $user = Auth::user();

        if (! Hash::check($data['old_password'], $user->password)) {
            return back()->withErrors(['old_password' => 'Password lama salah.']);
        }

        $user->update(['password' => Hash::make($data['new_password'])]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
