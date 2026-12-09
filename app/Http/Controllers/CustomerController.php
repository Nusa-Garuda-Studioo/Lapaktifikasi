<?php

namespace App\Http\Controllers;

use App\Models\CustomerModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class CustomerController extends Controller
{
    public function index(Request $request, $id)
    {
        $currentUser = Auth::user();
        if ($currentUser && method_exists($currentUser, 'isSeller') && $currentUser->isSeller()) {
            return redirect('/seller/profil');
        }
        if ($currentUser && method_exists($currentUser, 'isAdmin') && $currentUser->isAdmin()) {
            return redirect()->route('admin.setting_website');
        }

        $returnTo = trim((string) $request->query('return_to', ''));
        if ($returnTo !== '') {
            $parsed = parse_url($returnTo);
            $appHost = parse_url(config('app.url', ''), PHP_URL_HOST) ?: $request->getHost();
            if (
                (str_starts_with($returnTo, '/') && !str_starts_with($returnTo, '//'))
                || (is_array($parsed) && !empty($parsed['host']) && strcasecmp($parsed['host'], (string) $appHost) === 0)
            ) {
                session(['profile_return_to' => $returnTo]);
            }
        }

        $user = User::find($id);

        if ($user && $user->role_id == 2) {
            CustomerModel::firstOrCreate(['user_id' => $user->id]);
            $user->load('customer');
        }

        return view('customer.index', compact('user'));
    }

    public function update_profile(Request $request)
    {
        $user = Auth::user();
        if (!$user || $user->role_id != 2) {
            return redirect()->back()->with('error', 'Akses pembaruan profil pelanggan tidak valid.');
        }

        $customerRecord = CustomerModel::firstOrCreate(['user_id' => $user->id]);

        $rawPhone = preg_replace('/[\s\-\(\)]/', '', (string) $request->input('nomor_telepon', ''));
        $request->merge(['nomor_telepon' => $rawPhone]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:120',
            'nomor_telepon' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,13}$/'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nomor_telepon.required' => 'Nomor WhatsApp wajib diisi.',
            'nomor_telepon.regex' => 'Format nomor WhatsApp tidak valid. Gunakan awalan 08 atau 628 (minimal 10 digit angka).',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput()->with('error', $validator->errors()->first());
        }

        if (
            trim((string) $request->input('name')) === trim((string) $user->name)
            && $rawPhone === trim((string) $customerRecord->nomor_telepon)
        ) {
            Session::flash('warning', 'Tidak ada perubahan data profil.');
            return redirect('profile_customer/' . $user->id);
        }

        $user->update(['name' => trim((string) $request->input('name'))]);
        $customerRecord->update(['nomor_telepon' => $rawPhone]);
        Cache::forget('customer_user_' . $user->id);

        $returnTo = session()->pull('profile_return_to');
        Session::flash('success', 'Profil Anda berhasil diperbarui.');

        if ($returnTo) {
            return redirect($returnTo);
        }

        return redirect('profile_customer/' . $user->id);
    }
}
