<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TriPayCheck extends Command
{
    protected $signature = 'tripay:check';

    protected $description = 'Diagnosa konfigurasi & autentikasi TriPay (tanpa menampilkan kredensial)';

    public function handle(): int
    {
        $apiKey = (string) config('tripay.api_key');
        $private = (string) config('tripay.private_key');
        $merchant = (string) config('tripay.merchant_code');
        $base = (string) config('tripay.base_url');
        $isProd = (bool) config('tripay.is_production');

        $this->line('Mode           : ' . config('tripay.mode') . ($isProd ? ' (PRODUCTION)' : ' (SANDBOX)'));
        $this->line('Base URL       : ' . $base);
        $this->line('API key        : ' . ($apiKey === '' ? 'KOSONG' : 'terisi, ' . strlen($apiKey) . ' karakter, ' . (str_starts_with($apiKey, 'DEV-') ? 'berformat sandbox (DEV-)' : 'berformat production')));
        $this->line('Private key    : ' . ($private === '' ? 'KOSONG' : 'terisi, ' . strlen($private) . ' karakter'));
        $this->line('Merchant code  : ' . ($merchant === '' ? 'KOSONG' : $merchant));

        foreach ([$apiKey => 'TRIPAY_API_KEY', $private => 'TRIPAY_PRIVATE_KEY', $merchant => 'TRIPAY_MERCHANT_CODE'] as $v => $name) {
            if ($v !== trim($v) || str_contains($v, '"') || str_contains($v, "'")) {
                $this->warn("{$name} mengandung spasi/tanda kutip di awal/akhir, bersihkan di .env.");
            }
        }

        if ($apiKey === '') {
            $this->error('API key kosong, tidak bisa tes koneksi.');
            return self::FAILURE;
        }

        if (!$isProd && !str_starts_with($apiKey, 'DEV-')) {
            $this->warn('Mode sandbox tetapi API key bukan format DEV-. Kemungkinan key production dipakai di sandbox.');
        }
        if ($isProd && str_starts_with($apiKey, 'DEV-')) {
            $this->warn('Mode production tetapi API key berformat sandbox (DEV-).');
        }

        $res = Http::withToken($apiKey)->timeout(10)->get(rtrim($base, '/') . '/merchant/payment-channel');
        $this->line('HTTP status    : ' . $res->status());
        $this->line('Pesan TriPay   : ' . ($res->json('message') ?? '-'));

        if ($res->successful() && $res->json('success')) {
            $this->info('API key valid. Channel aktif: ' . count($res->json('data') ?? []));
            $this->comment('Catatan: private key & merchant code baru teruji saat membuat transaksi (signature).');
            return self::SUCCESS;
        }

        $this->error('Autentikasi gagal: periksa API key terhadap mode (sandbox/production) di dashboard TriPay.');
        return self::FAILURE;
    }
}
