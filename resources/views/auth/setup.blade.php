<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inisialisasi Sistem - Koperasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        body.auth-bg { background: #0f172a; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 0; }
        .auth-card { max-width: 560px; width: 100%; }
    </style>
</head>
<body class="auth-bg">
    <div class="card auth-card shadow-lg border-0 rounded-4 p-2">
        <div class="card-body">
            <div class="text-center mb-4">
                <span class="stat-icon mx-auto mb-2" style="background:#dcfce7;color:#16a34a;"><i class="fa-solid fa-gears"></i></span>
                <h4 class="fw-bold mb-0">Inisialisasi Sistem Koperasi</h4>
                <small class="text-muted">Database kosong terdeteksi. Buat akun Super Admin pertama untuk memulai.</small>
            </div>

            @if($errors->any())
                <div class="alert alert-danger">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('setup.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap Super Admin</label>
                    <input type="text" name="full_name" class="form-control" value="{{ old('full_name') }}" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold">NIK (KTP)</label>
                        <input type="text" name="nik" class="form-control" value="{{ old('nik') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold">Username Login</label>
                        <input type="text" name="username" class="form-control" value="{{ old('username') }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat Kantor Koperasi</label>
                    <textarea name="address" class="form-control" rows="2">{{ old('address') }}</textarea>
                </div>
                <button type="submit" class="btn btn-success w-100 fw-bold">Simpan & Inisialisasi Sistem</button>
            </form>
        </div>
    </div>
</body>
</html>
