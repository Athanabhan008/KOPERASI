@extends('layouts.app')
@section('title', 'Ganti Password')

@section('content')
<div class="card-kop" style="max-width:480px;">
    <h5 class="fw-bold mb-1">Ganti Password Akun</h5>
    <p class="text-muted small mb-4">Pastikan password baru mudah diingat namun tetap aman.</p>

    <form method="POST" action="{{ route('password.update') }}" class="form-confirm"
        data-confirm-title="Simpan Password Baru?"
        data-confirm-text="Anda akan tetap login menggunakan password baru setelah ini.">
        @csrf
        <div class="mb-3">
            <label class="form-label small fw-semibold">Password Lama</label>
            <input type="password" name="old_password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Password Baru</label>
            <input type="password" name="new_password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
            <input type="password" name="new_password_confirmation" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-success fw-bold">Simpan Password Baru</button>
    </form>
</div>
@endsection
