@extends('layout')

@section('title', 'Profil Saya')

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
    @elseif($warning = Session::get('warning'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: "top-end",
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                        icon: "warning",
                        title: @json($warning)
                    });
                }
            });
        </script>
    @endif

    @if($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: "error",
                        title: "Gagal Mengubah Profil",
                        html: {!! json_encode(implode('<br>', array_map('e', $errors->all()))) !!}
                    });
                }
            });
        </script>
    @endif

    @php
        $avatarFile = $user->profile_picture ?: session('profile_picture');
        $displayName = Auth::user()->name == '' ? 'User Baru' : $user->name;
        $initials = strtoupper(mb_substr(trim($displayName), 0, 2));
    @endphp

    <div class="profile-container">
        <h1 class="profile-header-title">Profil Anda</h1>

        <div class="profile-grid">
            <!-- Left Card: Visual profile -->
            <div class="mono-card text-center">
                <div class="profile-avatar-wrapper">
                    @if($avatarFile && file_exists(public_path('assets/img/avatar/' . $avatarFile)))
                        <img class="profile-avatar-img"
                             src="{{ \App\Support\MediaUrl::optimized('assets/img/avatar/' . $avatarFile) }}"
                             alt="Foto profil {{ $displayName }}"
                             width="104" height="104">
                    @else
                        <div class="profile-avatar-fallback" aria-hidden="true">{{ $initials }}</div>
                    @endif
                </div>

                <h2 class="profile-user-name">{{ $displayName }}</h2>
                <p class="profile-user-email">{{ $user->email }}</p>

                <span class="profile-badge">
                    @if(Auth::user()->role_id == 1)
                        Administrator
                    @elseif(Auth::user()->role_id == 3)
                        Mitra Seller
                    @else
                        Customer
                    @endif
                </span>

                <div class="profile-meta-list">
                    <div class="profile-meta-item">
                        <span class="profile-meta-label">ID Akun</span>
                        <span class="profile-meta-value">#{{ str_pad($user->id, 5, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <div class="profile-meta-item">
                        <span class="profile-meta-label">Bergabung</span>
                        <span class="profile-meta-value">{{ $user->created_at ? $user->created_at->format('d M Y') : '-' }}</span>
                    </div>
                    <div class="profile-meta-item">
                        <span class="profile-meta-label">Telegram</span>
                        <span class="profile-meta-value">
                            @if($user->hasTelegram())
                                <span style="color: #15803d;"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Terhubung</span>
                            @elseif($user->telegram_blocked_at)
                                <span style="color: #b91c1c;"><i class="bi bi-x-circle-fill" aria-hidden="true"></i> Diblokir</span>
                            @else
                                <span class="text-muted">Belum Taut</span>
                            @endif
                        </span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Settings + Telegram -->
            <div class="d-flex flex-column" style="gap: 20px;">
                <!-- Card 1: Pengaturan Profil -->
                <div class="mono-card">
                    <h2 class="form-title">Pengaturan Profil</h2>

                    <form method="post" action="{{ url('update_profile') }}">
                        @csrf

                        @if($user->customer && $user->customer->count() > 0)
                            @foreach($user->customer as $item)
                                <!-- Name Field -->
                                <div class="mono-form-group">
                                    <label class="mono-form-label" for="profile_name">Nama Lengkap</label>
                                    <div class="mono-input-wrapper">
                                        <input type="text" id="profile_name" class="mono-input @error('name') is-invalid @enderror" name="name" autocomplete="name"
                                            placeholder="Nama Lengkap Anda" value="{{ old('name', (Auth::user()->name == '' ? '' : $user->name)) }}">
                                        <i class="bi bi-person-fill mono-input-icon" aria-hidden="true"></i>
                                    </div>
                                    @error('name')
                                        <div class="text-danger small mt-1">
                                            <i class="bi bi-exclamation-circle-fill mr-1" aria-hidden="true"></i> {{ $message }}
                                        </div>
                                    @enderror
                                    @if($user->name == '' && !$errors->has('name'))
                                        <div class="mono-warning">
                                            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                            <span>Isi nama lengkap Anda (Wajib).</span>
                                        </div>
                                    @endif
                                </div>

                                <!-- Email Field (Readonly) -->
                                <div class="mono-form-group">
                                    <label class="mono-form-label" for="profile_email">Alamat Email</label>
                                    <div class="mono-input-wrapper">
                                        <input type="email" id="profile_email" class="mono-input" placeholder="Email" name="email" autocomplete="email"
                                            value="{{ $user->email }}" readonly>
                                        <i class="bi bi-envelope-at-fill mono-input-icon" aria-hidden="true"></i>
                                    </div>
                                </div>

                                <!-- Phone Number Field -->
                                <div class="mono-form-group">
                                    <label class="mono-form-label" for="profile_phone">Nomor Telepon / WhatsApp</label>
                                    <div class="mono-input-wrapper">
                                        <input type="tel" id="profile_phone" class="mono-input @error('nomor_telepon') is-invalid @enderror" placeholder="Contoh: 081234567890" name="nomor_telepon"
                                            autocomplete="tel"
                                            value="{{ old('nomor_telepon', ($item->nomor_telepon == '' ? '' : $item->nomor_telepon)) }}">
                                        <i class="bi bi-telephone-fill mono-input-icon" aria-hidden="true"></i>
                                    </div>
                                    @error('nomor_telepon')
                                        <div class="text-danger small mt-1">
                                            <i class="bi bi-exclamation-circle-fill mr-1" aria-hidden="true"></i> {{ $message }}
                                        </div>
                                    @enderror
                                    @if($item->nomor_telepon == '' && !$errors->has('nomor_telepon'))
                                        <div class="mono-warning">
                                            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                            <span>Isi nomor telepon agar admin dapat menghubungi Anda jika terjadi kendala pembayaran (Wajib).</span>
                                        </div>
                                    @endif
                                </div>

                                <!-- Submit Button -->
                                <div class="btn-wrapper">
                                    <button type="submit" name="simpan" class="mono-btn-primary">
                                        <i class="bi bi-check2-circle" aria-hidden="true"></i> Simpan Perubahan
                                    </button>
                                </div>
                            @endforeach
                        @else
                            <!-- Fallback for Admin or users without customer record -->
                            <div class="mono-form-group">
                                <label class="mono-form-label" for="profile_name_fallback">Nama Lengkap</label>
                                <div class="mono-input-wrapper">
                                    <input type="text" id="profile_name_fallback" class="mono-input" name="name" autocomplete="name"
                                        placeholder="Nama Lengkap Anda" value="{{ $user->name }}">
                                    <i class="bi bi-person-fill mono-input-icon" aria-hidden="true"></i>
                                </div>
                            </div>

                            <div class="mono-form-group">
                                <label class="mono-form-label" for="profile_email_fallback">Alamat Email</label>
                                <div class="mono-input-wrapper">
                                    <input type="email" id="profile_email_fallback" class="mono-input" placeholder="Email" name="email" value="{{ $user->email }}" readonly>
                                    <i class="bi bi-envelope-at-fill mono-input-icon" aria-hidden="true"></i>
                                </div>
                            </div>

                            <div class="btn-wrapper">
                                <button type="submit" name="simpan" class="mono-btn-primary">
                                    <i class="bi bi-check2-circle" aria-hidden="true"></i> Simpan Perubahan
                                </button>
                            </div>
                        @endif
                    </form>
                </div>

                <!-- Card 2: Hubungkan Telegram Customer -->
                @if(!$user->isSeller() && !$user->isAdmin())
                    <x-telegram-link-card
                        :user="$user"
                        role="customer"
                        card-id="telegram-section"
                        wrapper-class="mono-card"
                        :show-channel-preference="true"
                    />
                @endif
            </div>
        </div>
    </div>

@endsection
