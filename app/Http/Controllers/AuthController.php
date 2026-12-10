<?php

namespace App\Http\Controllers;

use App\Models\CustomerModel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    protected $messages = [
        'email.required' => 'Email harus diisi.',
        'email.email' => 'Email harus valid.',
        'email.unique' => 'Email sudah terdaftar, silakan gunakan email lain atau login.',
        'password.required' => 'Password harus diisi.',
        'password.min' => 'Password harus memiliki setidaknya :min karakter.',
    ];

    protected function setSessionFlash($detectMessage, $message): void
    {
        Session::flash($detectMessage, $message);
    }

    protected function setSessionHelper($param1, $param2, $param3, $param4)
    {
        return session([
            'id' => $param1,
            'profile_picture' => $param2,
            'nama_lengkap' => $param3,
            'email' => $param4,
        ]);
    }

    protected function setIconProfile(): string
    {
        $directory = public_path('assets/img/avatar/');
        if (!is_dir($directory)) {
            return 'avatar-1.png';
        }
        $contents = array_diff(scandir($directory) ?: [], ['..', '.']);
        $icons = [];

        foreach ($contents as $item) {
            if (in_array(strtolower($item), ['avatar-admin.png', 'avatar-admin.webp'], true)) {
                continue;
            }
            if (is_file($directory . $item)) {
                $icons[] = $item;
            }
        }

        if (empty($icons)) {
            return 'avatar-1.png';
        }

        return $icons[array_rand($icons)];
    }

    protected function storeSafeIntendedUrl(Request $request): void
    {
        $redirect = trim((string) $request->query('redirect', ''));
        if ($redirect === '') {
            return;
        }

        // Hanya izinkan path relatif internal atau URL dengan host yang sama
        if (str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            session(['url.intended' => $redirect]);
            return;
        }

        $parsed = parse_url($redirect);
        $appHost = parse_url(config('app.url', ''), PHP_URL_HOST) ?: $request->getHost();
        if (
            is_array($parsed)
            && !empty($parsed['host'])
            && strcasecmp($parsed['host'], (string) $appHost) === 0
            && in_array(strtolower((string) ($parsed['scheme'] ?? '')), ['http', 'https'], true)
        ) {
            session(['url.intended' => $redirect]);
        }
    }

    public function index(Request $request)
    {
        if ($request->query('ref')) {
            session(['ref' => strtoupper(trim((string) $request->query('ref')))]);
        }
        $this->storeSafeIntendedUrl($request);
        return view('auth.login');
    }

    public function proses_login(Request $request)
    {
        $email = $request->input('email');
        $password = $request->input('password');
        $userFromDatabase = User::where('email', $email)->first();

        $rules = [
            'email' => 'required|email',
            'password' => 'required',
        ];

        $validator = Validator::make($request->all(), $rules, $this->messages);
        $remember = $request->has('remember');

        if ($validator->fails()) {
            return redirect('/login')
                ->withErrors($validator)
                ->withInput($request->except('password'));
        }

        if (Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            $request->session()->regenerate();

            if (Auth::user()->is_banned) {
                $reason = Auth::user()->banned_reason;
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('banned.page')->with('banned_reason', $reason);
            }

            $this->setSessionHelper(
                $userFromDatabase->id,
                $userFromDatabase->profile_picture,
                $userFromDatabase->name,
                $userFromDatabase->email
            );
            $this->setSessionFlash('success', 'Selamat datang di Lapaktifikasi.');

            if ($userFromDatabase->role_id == 1) {
                return redirect('/dashboard');
            }
            if ($userFromDatabase->role_id == 3) {
                return redirect('/seller/dashboard');
            }

            return redirect()->intended(route('premium.katalog'));
        }

        $this->setSessionFlash('error', 'Proses login gagal. Pastikan email dan password Anda benar.');
        return redirect('/login')
            ->withErrors($validator)
            ->withInput($request->except('password'));
    }

    public function pendaftaran(Request $request)
    {
        $ref = $request->query('ref');
        if ($ref) {
            session(['ref' => strtoupper(trim((string) $ref))]);
        }
        return view('auth.pendaftaran', compact('ref'));
    }

    public function proses_pendaftaran(Request $request)
    {
        $email = $request->input('email');
        $password = $request->input('password');

        $rules = [
            'email' => 'required|email|unique:users',
            'password' => 'required|min:10',
        ];

        $validator = Validator::make($request->all(), $rules, $this->messages);

        if ($validator->fails()) {
            return redirect('/pendaftaran')
                ->withErrors($validator)
                ->withInput($request->except('password', 'password_confirmation'));
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($email, $password, $request) {
                $newUser = User::create([
                    'email' => $email,
                    'password' => Hash::make($password),
                    'profile_picture' => $this->setIconProfile(),
                    'role_id' => 2,
                ]);

                $refCode = strtoupper(trim((string) ($request->input('ref') ?? session('ref'))));
                $referrer = null;
                if ($refCode !== '') {
                    $referrer = CustomerModel::where('kode_referral', $refCode)->first();
                }

                CustomerModel::create([
                    'user_id' => $newUser->id,
                    'direferensikan_oleh' => $referrer?->id,
                ]);
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $this->setSessionFlash('success', 'Akun Anda sudah terdaftar. Silakan login terlebih dahulu.');
            return redirect('/login')->withInput($request->only('email'));
        }

        session()->forget('ref');

        $this->setSessionFlash('success', 'Berhasil mendaftar. Silakan login terlebih dahulu.');
        return redirect('/login')->withInput($request->only('email'));
    }

    public function redirect(Request $request)
    {
        if ($request->query('ref')) {
            session(['ref' => strtoupper(trim((string) $request->query('ref')))]);
        }
        $this->storeSafeIntendedUrl($request);
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        try {
            $userFromGoogle = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Google OAuth callback gagal/dibatalkan: ' . $e->getMessage());
            return redirect()->route('login')
                ->with('error', 'Login dengan Google dibatalkan atau sesi kedaluwarsa. Silakan coba lagi.');
        }

        $userFromDatabase = User::where('email', $userFromGoogle->getEmail())->first();

        if (!$userFromDatabase) {
            try {
                $newUser = \Illuminate\Support\Facades\DB::transaction(function () use ($userFromGoogle) {
                    $created = User::create([
                        'email' => $userFromGoogle->getEmail(),
                        'name' => $userFromGoogle->getName(),
                        'password' => Hash::make(Str::random(24)),
                        'profile_picture' => $this->setIconProfile(),
                        'role_id' => 2,
                    ]);

                    $refCode = session('ref');
                    $referrer = null;
                    if (!empty($refCode)) {
                        $referrer = CustomerModel::where('kode_referral', strtoupper(trim((string) $refCode)))->first();
                    }

                    CustomerModel::create([
                        'user_id' => $created->id,
                        'direferensikan_oleh' => $referrer?->id,
                    ]);

                    return $created;
                });
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                $userFromDatabase = User::where('email', $userFromGoogle->getEmail())->firstOrFail();
                $newUser = null;
            }

            if ($newUser) {
                session()->forget('ref');

                Auth::login($newUser, true);
                session()->regenerate();
                $this->setSessionHelper(
                    $newUser->id,
                    $newUser->profile_picture,
                    $newUser->name,
                    $newUser->email
                );
                $this->setSessionFlash('success', 'Berhasil mendaftar. Selamat datang di Lapaktifikasi.');
                return redirect('profile_customer/' . $newUser->id);
            }
        }

        if ($userFromDatabase->is_banned) {
            return redirect()->route('banned.page')->with('banned_reason', $userFromDatabase->banned_reason);
        }

        Auth::login($userFromDatabase, true);
        session()->regenerate();
        $this->setSessionHelper(
            $userFromDatabase->id,
            $userFromDatabase->profile_picture,
            $userFromDatabase->name,
            $userFromDatabase->email
        );
        $this->setSessionFlash('success', 'Selamat datang di Lapaktifikasi.');

        if ($userFromDatabase->role_id == 1) {
            return redirect('/dashboard');
        }
        if ($userFromDatabase->role_id == 3) {
            return redirect('/seller/dashboard');
        }

        return redirect()->intended(route('premium.katalog'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->setSessionFlash('logout', 'Anda telah berhasil logout.');

        return redirect('/');
    }
}
