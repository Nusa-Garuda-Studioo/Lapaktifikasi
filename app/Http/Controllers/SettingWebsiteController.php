<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SettingWebsite;
use App\Services\AppCacheService;
use Illuminate\Support\Facades\File;

class SettingWebsiteController extends Controller
{
    public function index()
    {
        $settings = SettingWebsite::firstOrCreate(
            ['id' => 1],
            [
                'site_name' => 'Lapaktifikasi',
                'site_description' => 'Platform Jasa Digital',
            ]
        );
        $pushSubscriptions = \App\Models\PushSubscription::with('user')->latest()->take(30)->get();
        $redisTelemetry = app(AppCacheService::class)->getRedisTelemetry();
        $cacheDomains = AppCacheService::ALL_DOMAINS;

        return view('admin.setting_website.index', compact(
            'settings',
            'pushSubscriptions',
            'redisTelemetry',
            'cacheDomains'
        ));
    }

    public function flushCache(Request $request)
    {
        $domain = (string) $request->input('domain', 'all');
        $cacheService = app(AppCacheService::class);

        if ($domain === 'all') {
            $cacheService->flushAllPublic();
            return redirect()->back()->with('success', 'Seluruh cache aplikasi (DB 1) berhasil dibersihkan. Session login user (DB 2) & antrean Queue (DB 0) tetap aman.');
        }

        if (!array_key_exists($domain, AppCacheService::ALL_DOMAINS)) {
            return redirect()->back()->with('error', 'Domain cache tidak dikenali.');
        }

        $cacheService->flushDomain($domain);
        $label = AppCacheService::ALL_DOMAINS[$domain];

        return redirect()->back()->with('success', "Cache domain '{$label}' berhasil di-refresh (versi domain dinaikkan secara instan).");
    }

    public function warmupCache()
    {
        $result = app(AppCacheService::class)->warmup();

        return redirect()->back()->with('success', "Warmup cache Redis selesai dalam {$result['elapsed_ms']} ms (Landing, Event/War Pool, News, Sitemap, Settings siap melayani traffic).");
    }

    public function update(Request $request)
    {
        $request->validate([
            'site_name' => 'required|string|max:255',
            'site_description' => 'nullable|string',
            'contact_email' => 'nullable|email',
            'contact_phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'maps_embed_url' => 'nullable|string',
            'logo' => 'nullable|file|mimes:jpeg,png,jpg,svg,webp|max:2048',
            'favicon' => 'nullable|file|mimes:jpeg,png,jpg,ico,svg|max:1024',
            'auth_hero' => 'nullable|file|mimes:jpeg,png,jpg,svg,webp|max:3072',
            'visi_logo' => 'nullable|file|mimes:jpeg,png,jpg,svg,webp|max:2048',
            'misi_logo' => 'nullable|file|mimes:jpeg,png,jpg,svg,webp|max:2048',
        ]);

        $isMidtrans = $request->boolean('is_midtrans_active');
        $isTripay = $request->boolean('is_tripay_active');
        $isPakasir = $request->boolean('is_pakasir_active');

        if (!$isMidtrans && !$isTripay && !$isPakasir) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['payment_gateways' => 'Minimal salah satu Gateway Pembayaran harus aktif agar pelanggan dapat bertransaksi.']);
        }

        $settings = SettingWebsite::first() ?? new SettingWebsite();

        $settings->site_name = $request->site_name;
        $settings->site_description = $request->site_description;
        $settings->contact_email = $request->contact_email;
        $settings->contact_phone = $request->contact_phone;
        $settings->address = $request->address;

        $mapsEmbed = trim((string) $request->maps_embed_url);
        if ($mapsEmbed !== '') {
            if (preg_match('/src=[\'"]([^\'"]+)[\'"]/', $mapsEmbed, $matches)) {
                $mapsEmbed = trim($matches[1]);
            }
            if (!filter_var($mapsEmbed, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($mapsEmbed), 'https://')) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['maps_embed_url' => 'URL Maps Embed harus berupa tautan https:// yang valid.']);
            }
        }
        $settings->maps_embed_url = $mapsEmbed !== '' ? $mapsEmbed : null;

        $settings->is_midtrans_active = $isMidtrans;
        $settings->is_tripay_active = $isTripay;
        $settings->is_pakasir_active = $isPakasir;

        if ($request->hasFile('logo')) {
            if ($settings->logo_path && File::exists(public_path($settings->logo_path))) {
                File::delete(public_path($settings->logo_path));
            }
            $logo = $request->file('logo');
            $logoName = 'logo_' . time() . '.' . $logo->getClientOriginalExtension();
            $logo->move(public_path('assets/img'), $logoName);
            $settings->logo_path = 'assets/img/' . $logoName;
        }

        if ($request->hasFile('favicon')) {
            if ($settings->favicon_path && File::exists(public_path($settings->favicon_path))) {
                File::delete(public_path($settings->favicon_path));
            }
            $favicon = $request->file('favicon');
            $faviconName = 'favicon_' . time() . '.' . $favicon->getClientOriginalExtension();
            $favicon->move(public_path('assets/img'), $faviconName);
            $settings->favicon_path = 'assets/img/' . $faviconName;
        }

        if ($request->hasFile('auth_hero')) {
            if ($settings->auth_hero_path && File::exists(public_path($settings->auth_hero_path))) {
                File::delete(public_path($settings->auth_hero_path));
            }
            $authHero = $request->file('auth_hero');
            $authHeroName = 'auth_hero_' . time() . '.' . $authHero->getClientOriginalExtension();
            $authHero->move(public_path('assets/img'), $authHeroName);
            $settings->auth_hero_path = 'assets/img/' . $authHeroName;
        }

        if ($request->hasFile('visi_logo')) {
            if ($settings->visi_logo_path && File::exists(public_path($settings->visi_logo_path))) {
                File::delete(public_path($settings->visi_logo_path));
            }
            $visiLogo = $request->file('visi_logo');
            $visiLogoName = 'visi_logo_' . time() . '.' . $visiLogo->getClientOriginalExtension();
            $visiLogo->move(public_path('assets/img'), $visiLogoName);
            $settings->visi_logo_path = 'assets/img/' . $visiLogoName;
        }

        if ($request->hasFile('misi_logo')) {
            if ($settings->misi_logo_path && File::exists(public_path($settings->misi_logo_path))) {
                File::delete(public_path($settings->misi_logo_path));
            }
            $misiLogo = $request->file('misi_logo');
            $misiLogoName = 'misi_logo_' . time() . '.' . $misiLogo->getClientOriginalExtension();
            $misiLogo->move(public_path('assets/img'), $misiLogoName);
            $settings->misi_logo_path = 'assets/img/' . $misiLogoName;
        }

        $settings->save();

        \Illuminate\Support\Facades\Cache::forget('setting_website_global');
        \Illuminate\Support\Facades\Cache::forget('api_landing_home');
        \Illuminate\Support\Facades\Cache::forget('api_payment_channels');

        return redirect()->back()->with('success', 'Pengaturan Website berhasil diperbarui!');
    }
}
