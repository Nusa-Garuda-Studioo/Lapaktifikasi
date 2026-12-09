@extends('layout')

@section('title', 'Ganti Password')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/customer-dashboard.css') }}">
@endpush

@section('content')

@if($success = Session::get('success'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                icon: "success",
                title: @json($success)
            });
        }
    });
</script>
@elseif($error = Session::get('error'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                icon: "error",
                title: @json($error)
            });
        }
    });
</script>
@endif

    <div class="profile-container">
        <h1 class="profile-header-title">Ganti Password</h1>

        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="mono-card">
                    <h2 class="form-title">Ubah Kredensial Keamanan</h2>

                    <form method="post" action="{{ url('proses_ganti_password') }}">
                        @csrf

                        <!-- Password Lama -->
                        <div class="mono-form-group">
                            <label class="mono-form-label" for="password_lama">Password Saat Ini (Lama)</label>
                            <div class="mono-input-wrapper">
                                <input type="password" class="mono-input" id="password_lama" name="password_lama"
                                    autocomplete="current-password" required>
                                <i class="bi bi-key-fill mono-input-icon" aria-hidden="true"></i>
                            </div>
                            @if ($errors->has('password_lama'))
                                <div class="mono-warning">
                                    <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                    <span>{{ ucfirst($errors->first('password_lama')) }}</span>
                                </div>
                            @endif
                        </div>

                        <!-- Password Baru -->
                        <div class="mono-form-group">
                            <label class="mono-form-label" for="password_baru">Password Baru</label>
                            <div class="mono-input-wrapper">
                                <input type="password" class="mono-input" id="password_baru" name="password_baru"
                                    autocomplete="new-password" value="{{ old('password_baru') }}" required>
                                <i class="bi bi-shield-lock-fill mono-input-icon" aria-hidden="true"></i>
                            </div>
                            @if ($errors->has('password_baru'))
                                <div class="mono-warning">
                                    <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                    <span>{{ ucfirst($errors->first('password_baru')) }}</span>
                                </div>
                            @endif
                        </div>

                        <!-- Konfirmasi Password Baru -->
                        <div class="mono-form-group">
                            <label class="mono-form-label" for="konfirmasi_password_baru">Konfirmasi Password Baru</label>
                            <div class="mono-input-wrapper">
                                <input type="password" class="mono-input" id="konfirmasi_password_baru"
                                    name="konfirmasi_password_baru" autocomplete="new-password"
                                    value="{{ old('konfirmasi_password_baru') }}" required>
                                <i class="bi bi-shield-fill-check mono-input-icon" aria-hidden="true"></i>
                            </div>
                            @if ($errors->has('konfirmasi_password_baru'))
                                <div class="mono-warning">
                                    <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                    <span>{{ ucfirst($errors->first('konfirmasi_password_baru')) }}</span>
                                </div>
                            @endif
                        </div>

                        <!-- Lihat Password Checkbox -->
                        <label class="mono-checkbox-wrapper" for="lihat_password">
                            <input class="mono-checkbox" type="checkbox" id="lihat_password">
                            <span class="mono-checkbox-label">Lihat Password</span>
                        </label>

                        <!-- Submit Button -->
                        <div class="btn-wrapper">
                            <button type="submit" name="ganti" class="mono-btn-primary">
                                <i class="bi bi-shield-check" aria-hidden="true"></i> Ganti Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<script>
    (function() {
        var toggle = document.getElementById('lihat_password');
        if (!toggle) return;
        toggle.addEventListener('change', function() {
            var type = toggle.checked ? 'text' : 'password';
            ['password_lama', 'password_baru', 'konfirmasi_password_baru'].forEach(function(id) {
                var input = document.getElementById(id);
                if (input) input.type = type;
            });
        });
    })();
</script>

@endsection
