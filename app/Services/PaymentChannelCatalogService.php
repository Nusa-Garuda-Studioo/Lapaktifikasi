<?php

namespace App\Services;

use App\Exceptions\PaymentValidationException;
use App\Models\SettingWebsite;
use App\Services\Gateways\TriPayGateway;

class PaymentChannelCatalogService
{
    /**
     * Fallback metadata batas nominal & estimasi biaya channel TriPay jika API channel belum terisi.
     */
    private const TRIPAY_FALLBACK_CHANNELS = [
        [
            'code' => 'QRIS',
            'name' => 'QRIS (Semua E-Wallet & Mobile Banking)',
            'group' => 'E-Wallet',
            'active' => true,
            'minimum_amount' => 1000,
            'maximum_amount' => 10000000,
            'fee_customer' => ['flat' => 750, 'percent' => 0.7],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'OVO',
            'name' => 'OVO',
            'group' => 'E-Wallet',
            'active' => true,
            'minimum_amount' => 1000,
            'maximum_amount' => 10000000,
            'fee_customer' => ['flat' => 0, 'percent' => 3.0],
            'minimum_fee' => 1000,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'DANA',
            'name' => 'DANA',
            'group' => 'E-Wallet',
            'active' => true,
            'minimum_amount' => 1000,
            'maximum_amount' => 10000000,
            'fee_customer' => ['flat' => 0, 'percent' => 3.0],
            'minimum_fee' => 1000,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'SHOPEEPAY',
            'name' => 'ShopeePay',
            'group' => 'E-Wallet',
            'active' => true,
            'minimum_amount' => 1000,
            'maximum_amount' => 10000000,
            'fee_customer' => ['flat' => 0, 'percent' => 3.0],
            'minimum_fee' => 1000,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'BCAVA',
            'name' => 'BCA Virtual Account',
            'group' => 'Virtual Account',
            'active' => true,
            'minimum_amount' => 10000,
            'maximum_amount' => 50000000,
            'fee_customer' => ['flat' => 5500, 'percent' => 0],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'BRIVA',
            'name' => 'BRI Virtual Account',
            'group' => 'Virtual Account',
            'active' => true,
            'minimum_amount' => 10000,
            'maximum_amount' => 50000000,
            'fee_customer' => ['flat' => 4250, 'percent' => 0],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'BNIVA',
            'name' => 'BNI Virtual Account',
            'group' => 'Virtual Account',
            'active' => true,
            'minimum_amount' => 10000,
            'maximum_amount' => 50000000,
            'fee_customer' => ['flat' => 4250, 'percent' => 0],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'MANDIRIVA',
            'name' => 'Mandiri Virtual Account',
            'group' => 'Virtual Account',
            'active' => true,
            'minimum_amount' => 10000,
            'maximum_amount' => 50000000,
            'fee_customer' => ['flat' => 4250, 'percent' => 0],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'PERMATAVA',
            'name' => 'Permata Virtual Account',
            'group' => 'Virtual Account',
            'active' => true,
            'minimum_amount' => 10000,
            'maximum_amount' => 50000000,
            'fee_customer' => ['flat' => 4250, 'percent' => 0],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'CIMBVA',
            'name' => 'CIMB Niaga Virtual Account',
            'group' => 'Virtual Account',
            'active' => true,
            'minimum_amount' => 10000,
            'maximum_amount' => 50000000,
            'fee_customer' => ['flat' => 4250, 'percent' => 0],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'BSIVA',
            'name' => 'BSI Virtual Account',
            'group' => 'Virtual Account',
            'active' => true,
            'minimum_amount' => 10000,
            'maximum_amount' => 50000000,
            'fee_customer' => ['flat' => 4250, 'percent' => 0],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'ALFAMART',
            'name' => 'Alfamart',
            'group' => 'Convenience Store',
            'active' => true,
            'minimum_amount' => 10000,
            'maximum_amount' => 2500000,
            'fee_customer' => ['flat' => 3500, 'percent' => 0],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
        [
            'code' => 'INDOMARET',
            'name' => 'Indomaret',
            'group' => 'Convenience Store',
            'active' => true,
            'minimum_amount' => 10000,
            'maximum_amount' => 2500000,
            'fee_customer' => ['flat' => 3500, 'percent' => 0],
            'minimum_fee' => null,
            'maximum_fee' => null,
            'icon_url' => null,
        ],
    ];

    private const CATEGORY_META = [
        'qris' => [
            'label' => 'QRIS',
            'description' => 'Scan dengan semua aplikasi e-wallet dan mobile banking, cocok untuk nominal kecil hingga besar.',
        ],
        'ewallet' => [
            'label' => 'E-Wallet',
            'description' => 'Bayar langsung dari saldo dompet digital Anda.',
        ],
        'virtual_account' => [
            'label' => 'Transfer Bank / Virtual Account',
            'description' => 'Verifikasi otomatis lewat nomor Virtual Account bank (umumnya minimal Rp 10.000).',
        ],
        'convenience_store' => [
            'label' => 'Minimarket',
            'description' => 'Bayar tunai di kasir Alfamart atau Indomaret (minimal Rp 10.000).',
        ],
        'instant_snap' => [
            'label' => 'Pembayaran Instan (Pop-up)',
            'description' => 'Pilih QRIS, GoPay, Virtual Account, atau kartu kredit/debit melalui jendela pembayaran resmi.',
        ],
    ];

    /**
     * Susun katalog metode pembayaran terstruktur untuk nominal pesanan tertentu.
     */
    public function buildForOrder(int $amount, ?array $activeGateways = null, ?array $tripayChannels = null): array
    {
        $activeGateways = $activeGateways ?? SettingWebsite::getActiveGateways();
        $options = [];
        $tripayChannelsLoaded = false;

        if (in_array('tripay', $activeGateways, true)) {
            $rawChannels = $tripayChannels;
            if ($rawChannels === null) {
                try {
                    $rawChannels = (new TriPayGateway())->getPaymentChannels();
                } catch (\Throwable $e) {
                    $rawChannels = [];
                }
            }

            if (!empty($rawChannels)) {
                $tripayChannelsLoaded = true;
                $channelsToUse = $rawChannels;
            } else {
                $channelsToUse = self::TRIPAY_FALLBACK_CHANNELS;
            }

            foreach ($channelsToUse as $ch) {
                if (empty($ch['active'])) {
                    continue;
                }

                $code = strtoupper((string) ($ch['code'] ?? ''));
                if ($code === '') {
                    continue;
                }

                $category = $this->resolveTripayCategory($code, (string) ($ch['group'] ?? ''));
                $minAmount = $this->resolveMinAmount($code, $category, $ch['minimum_amount'] ?? null);
                $maxAmount = $this->resolveMaxAmount($code, $category, $ch['maximum_amount'] ?? null);

                $estimatedFee = $this->estimateTripayFee($ch, $amount);
                $eligibility = $this->evaluateEligibility($amount, $minAmount, $maxAmount, (string) ($ch['name'] ?? $code));

                $options[] = [
                    'key' => 'tripay:' . $code,
                    'gateway' => 'tripay',
                    'channel' => $code,
                    'name' => (string) ($ch['name'] ?? $code),
                    'subtitle' => $this->buildSubtitle($minAmount, $maxAmount, $estimatedFee),
                    'category' => $category,
                    'icon_url' => $ch['icon_url'] ?? null,
                    'min_amount' => $minAmount,
                    'max_amount' => $maxAmount,
                    'estimated_fee' => $estimatedFee,
                    'estimated_total' => $estimatedFee !== null ? ($amount + $estimatedFee) : null,
                    'fee_label' => $this->formatFeeLabel($ch, $estimatedFee),
                    'eligible' => $eligibility['eligible'],
                    'ineligible_reason' => $eligibility['reason'],
                    'is_recommended' => false,
                    'priority' => $this->computePriority('tripay', $code, $category, $estimatedFee),
                ];
            }
        }

        if (in_array('pakasir', $activeGateways, true)) {
            $minAmount = 1000;
            $maxAmount = 10000000;
            $eligibility = $this->evaluateEligibility($amount, $minAmount, $maxAmount, 'QRIS Direct (Pakasir)');
            $options[] = [
                'key' => 'pakasir:qris',
                'gateway' => 'pakasir',
                'channel' => 'qris',
                'name' => 'QRIS Direct (Pakasir)',
                'subtitle' => 'Min. Rp ' . number_format($minAmount, 0, ',', '.') . ' | Dialihkan ke halaman QRIS',
                'category' => 'qris',
                'icon_url' => null,
                'min_amount' => $minAmount,
                'max_amount' => $maxAmount,
                'estimated_fee' => null,
                'estimated_total' => null,
                'fee_label' => 'Dihitung di halaman QRIS',
                'eligible' => $eligibility['eligible'],
                'ineligible_reason' => $eligibility['reason'],
                'is_recommended' => false,
                'priority' => 25,
            ];
        }

        if (in_array('midtrans', $activeGateways, true)) {
            $minAmount = 1000;
            $maxAmount = 50000000;
            $eligibility = $this->evaluateEligibility($amount, $minAmount, $maxAmount, 'Midtrans (QRIS, E-Wallet, VA, Kartu)');
            $options[] = [
                'key' => 'midtrans:snap',
                'gateway' => 'midtrans',
                'channel' => 'snap',
                'name' => 'Midtrans (QRIS, GoPay, VA, Kartu)',
                'subtitle' => 'Min. Rp ' . number_format($minAmount, 0, ',', '.') . ' | Jendela pembayaran instan',
                'category' => 'instant_snap',
                'icon_url' => null,
                'min_amount' => $minAmount,
                'max_amount' => $maxAmount,
                'estimated_fee' => 0,
                'estimated_total' => $amount,
                'fee_label' => 'Sesuai metode di jendela Midtrans',
                'eligible' => $eligibility['eligible'],
                'ineligible_reason' => $eligibility['reason'],
                'is_recommended' => false,
                'priority' => 20,
            ];
        }

        // Tentukan 1 metode terbaik yang memenuhi syarat
        $recommended = $this->pickRecommendedOption($options);
        if ($recommended !== null) {
            foreach ($options as &$opt) {
                if ($opt['key'] === $recommended['key']) {
                    $opt['is_recommended'] = true;
                    break;
                }
            }
            unset($opt);
            $recommended['is_recommended'] = true;
        }

        // Kelompokkan ke kategori berurutan
        $categories = [];
        foreach (self::CATEGORY_META as $catKey => $meta) {
            $catOptions = array_values(array_filter($options, fn (array $opt) => $opt['category'] === $catKey));
            if (empty($catOptions)) {
                continue;
            }
            usort($catOptions, function (array $a, array $b) {
                if ($a['eligible'] !== $b['eligible']) {
                    return $a['eligible'] ? -1 : 1;
                }
                return $a['priority'] <=> $b['priority'];
            });
            $categories[] = [
                'key' => $catKey,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'options' => $catOptions,
            ];
        }

        $minSupported = null;
        foreach ($options as $opt) {
            if ($minSupported === null || $opt['min_amount'] < $minSupported) {
                $minSupported = $opt['min_amount'];
            }
        }

        return [
            'active_gateways' => $activeGateways,
            'categories' => $categories,
            'options' => $options,
            'recommended' => $recommended,
            'min_supported_amount' => $minSupported ?? 1000,
            'tripay_channels_loaded' => $tripayChannelsLoaded,
        ];
    }

    /**
     * Validasi pilihan gateway + channel terhadap aturan aktif & batas nominal.
     * Melempar PaymentValidationException jika tidak memenuhi syarat.
     */
    public function validateSelection(
        string $gateway,
        ?string $channel,
        int $amount,
        ?array $tripayChannels = null
    ): array {
        $gateway = strtolower(trim($gateway));
        $activeGateways = SettingWebsite::getActiveGateways();

        if (!in_array($gateway, $activeGateways, true)) {
            $catalog = $this->buildForOrder($amount, $activeGateways, $tripayChannels);
            throw new PaymentValidationException(
                'GATEWAY_DISABLED',
                'Metode Pembayaran Tidak Aktif',
                'Metode pembayaran ' . strtoupper($gateway) . ' sedang dinonaktifkan sementara oleh admin.',
                $catalog['recommended']
                    ? 'Silakan pilih ' . $catalog['recommended']['name'] . ' yang sedang aktif.'
                    : 'Silakan hubungi admin untuk bantuan.',
                ['recommended_option' => $catalog['recommended']]
            );
        }

        if ($amount <= 0) {
            throw new PaymentValidationException(
                'INVALID_AMOUNT',
                'Nominal Tagihan Tidak Valid',
                'Nominal tagihan tidak dapat diproses oleh layanan pembayaran.',
                'Silakan periksa kembali pesanan Anda di halaman riwayat.'
            );
        }

        $catalog = $this->buildForOrder($amount, $activeGateways, $tripayChannels);
        $channelCode = strtoupper(trim((string) ($channel ?? '')));

        $matched = null;
        foreach ($catalog['options'] as $opt) {
            if ($opt['gateway'] !== $gateway) {
                continue;
            }
            if ($gateway === 'tripay') {
                if (strtoupper($opt['channel']) === ($channelCode !== '' ? $channelCode : 'QRIS')) {
                    $matched = $opt;
                    break;
                }
            } else {
                $matched = $opt;
                break;
            }
        }

        if ($gateway === 'tripay' && $matched === null) {
            $requestedCode = $channelCode !== '' ? $channelCode : 'QRIS';
            // Jika daftar live TriPay berhasil dimuat dan channel tidak ada di daftar aktif
            if ($catalog['tripay_channels_loaded']) {
                throw new PaymentValidationException(
                    'CHANNEL_INACTIVE',
                    'Channel Pembayaran Tidak Tersedia',
                    "Metode pembayaran {$requestedCode} sedang tidak tersedia atau dalam pemeliharaan.",
                    $catalog['recommended']
                        ? 'Silakan gunakan ' . $catalog['recommended']['name'] . ' sebagai alternatif.'
                        : 'Silakan pilih metode pembayaran lainnya.',
                    ['recommended_option' => $catalog['recommended']]
                );
            }

            // Fallback: terapkan batas default berdasarkan tipe kode channel
            $category = $this->resolveTripayCategory($requestedCode, '');
            $minAmount = $this->resolveMinAmount($requestedCode, $category, null);
            $maxAmount = $this->resolveMaxAmount($requestedCode, $category, null);
            $eligibility = $this->evaluateEligibility($amount, $minAmount, $maxAmount, $requestedCode);

            $matched = [
                'key' => 'tripay:' . $requestedCode,
                'gateway' => 'tripay',
                'channel' => $requestedCode,
                'name' => $requestedCode,
                'min_amount' => $minAmount,
                'max_amount' => $maxAmount,
                'eligible' => $eligibility['eligible'],
                'ineligible_reason' => $eligibility['reason'],
            ];
        }

        if ($matched !== null && !$matched['eligible']) {
            $recommended = $catalog['recommended'];
            $isBelowMin = $amount < $matched['min_amount'];
            $minRp = 'Rp ' . number_format($matched['min_amount'], 0, ',', '.');
            $maxRp = 'Rp ' . number_format($matched['max_amount'], 0, ',', '.');
            $orderRp = 'Rp ' . number_format($amount, 0, ',', '.');

            if ($isBelowMin) {
                $message = "{$matched['name']} memerlukan minimal transaksi {$minRp}, sedangkan total tagihan Anda {$orderRp}.";
                $title = 'Nominal di Bawah Batas Minimal Metode';
                $code = 'AMOUNT_BELOW_MINIMUM';
            } else {
                $message = "{$matched['name']} memiliki batas maksimal transaksi {$maxRp}, sedangkan total tagihan Anda {$orderRp}.";
                $title = 'Nominal Melebihi Batas Maksimal Metode';
                $code = 'AMOUNT_ABOVE_MAXIMUM';
            }

            $suggestion = $recommended
                ? "Gunakan {$recommended['name']} yang mendukung nominal {$orderRp}."
                : 'Pilih metode pembayaran lain yang sesuai dengan nominal tagihan Anda.';

            throw new PaymentValidationException(
                $code,
                $title,
                $message,
                $suggestion,
                [
                    'min_amount' => $matched['min_amount'],
                    'max_amount' => $matched['max_amount'],
                    'order_amount' => $amount,
                    'channel' => $matched['channel'] ?? null,
                    'gateway' => $gateway,
                    'recommended_option' => $recommended,
                ]
            );
        }

        return $matched ?? [
            'key' => $gateway . ':' . ($channelCode ?: 'default'),
            'gateway' => $gateway,
            'channel' => $channelCode ?: 'default',
            'name' => strtoupper($gateway),
            'min_amount' => 1000,
            'max_amount' => 50000000,
            'eligible' => true,
        ];
    }

    /**
     * Cari alternatif metode pembayaran pada gateway berbeda jika gateway pilihan mengalami gangguan sistem.
     */
    public function findAlternativeOption(
        string $failedGateway,
        ?string $failedChannel,
        int $amount,
        ?array $tripayChannels = null
    ): ?array {
        $catalog = $this->buildForOrder($amount, null, $tripayChannels);
        $failedGateway = strtolower($failedGateway);
        $failedChannel = strtoupper((string) $failedChannel);

        // Prioritas 1: gateway berbeda yang aktif dan memenuhi syarat
        $diffGateway = array_values(array_filter(
            $catalog['options'],
            fn (array $opt) => $opt['eligible'] && $opt['gateway'] !== $failedGateway
        ));
        if (!empty($diffGateway)) {
            usort($diffGateway, fn (array $a, array $b) => $a['priority'] <=> $b['priority']);
            return $diffGateway[0];
        }

        // Prioritas 2: channel berbeda di gateway yang sama
        $diffChannel = array_values(array_filter(
            $catalog['options'],
            fn (array $opt) => $opt['eligible'] && strtoupper($opt['channel']) !== $failedChannel
        ));
        if (!empty($diffChannel)) {
            usort($diffChannel, fn (array $a, array $b) => $a['priority'] <=> $b['priority']);
            return $diffChannel[0];
        }

        return null;
    }

    /**
     * Hitung nominal minimum terendah yang didukung seluruh gateway aktif saat ini.
     */
    public function getMinimumSupportedAmount(?array $activeGateways = null, ?array $tripayChannels = null): int
    {
        $catalog = $this->buildForOrder(1000, $activeGateways, $tripayChannels);
        return (int) ($catalog['min_supported_amount'] ?? 1000);
    }

    /**
     * Hitung estimasi biaya admin customer berdasarkan struktur channel TriPay.
     */
    public function estimateTripayFee(array $channel, int $amount): ?int
    {
        $feeCfg = $channel['fee_customer'] ?? null;
        if (!is_array($feeCfg)) {
            return null;
        }

        $flat = (float) ($feeCfg['flat'] ?? 0);
        $percent = (float) ($feeCfg['percent'] ?? 0);
        $calculated = (int) round($flat + (($amount * $percent) / 100));

        if (isset($channel['minimum_fee']) && is_numeric($channel['minimum_fee']) && $channel['minimum_fee'] > 0) {
            $calculated = max($calculated, (int) $channel['minimum_fee']);
        }
        if (isset($channel['maximum_fee']) && is_numeric($channel['maximum_fee']) && $channel['maximum_fee'] > 0) {
            $calculated = min($calculated, (int) $channel['maximum_fee']);
        }

        return max(0, $calculated);
    }

    private function resolveTripayCategory(string $code, string $group): string
    {
        $upperCode = strtoupper($code);
        $lowerGroup = strtolower($group);

        if (str_contains($upperCode, 'QRIS')) {
            return 'qris';
        }
        if (str_contains($lowerGroup, 'virtual') || str_ends_with($upperCode, 'VA')) {
            return 'virtual_account';
        }
        if (str_contains($lowerGroup, 'convenience') || in_array($upperCode, ['ALFAMART', 'INDOMARET', 'ALFAMIDI'], true)) {
            return 'convenience_store';
        }
        return 'ewallet';
    }

    private function resolveMinAmount(string $code, string $category, mixed $rawMin): int
    {
        if (is_numeric($rawMin) && (int) $rawMin > 0) {
            return (int) $rawMin;
        }

        if ($category === 'virtual_account' || $category === 'convenience_store') {
            return 10000;
        }

        return 1000;
    }

    private function resolveMaxAmount(string $code, string $category, mixed $rawMax): int
    {
        if (is_numeric($rawMax) && (int) $rawMax > 0) {
            return (int) $rawMax;
        }

        return match ($category) {
            'convenience_store' => 2500000,
            'virtual_account' => 50000000,
            default => 10000000,
        };
    }

    private function evaluateEligibility(int $amount, int $minAmount, int $maxAmount, string $name): array
    {
        if ($amount < $minAmount) {
            $kurang = $minAmount - $amount;
            return [
                'eligible' => false,
                'reason' => 'Minimal Rp ' . number_format($minAmount, 0, ',', '.') . ' (kurang Rp ' . number_format($kurang, 0, ',', '.') . ')',
            ];
        }

        if ($amount > $maxAmount) {
            return [
                'eligible' => false,
                'reason' => 'Maksimal Rp ' . number_format($maxAmount, 0, ',', '.') . ' untuk ' . $name,
            ];
        }

        return [
            'eligible' => true,
            'reason' => null,
        ];
    }

    private function computePriority(string $gateway, string $code, string $category, ?int $estimatedFee): int
    {
        if ($category === 'qris') {
            return $code === 'QRIS' ? 5 : 10;
        }
        if ($category === 'ewallet') {
            return 30;
        }
        if ($category === 'virtual_account') {
            return 40 + (int) min(20, ($estimatedFee ?? 4250) / 500);
        }
        if ($category === 'convenience_store') {
            return 70;
        }
        return 50;
    }

    private function pickRecommendedOption(array $options): ?array
    {
        $eligible = array_values(array_filter($options, fn (array $opt) => $opt['eligible']));
        if (empty($eligible)) {
            return null;
        }

        usort($eligible, fn (array $a, array $b) => $a['priority'] <=> $b['priority']);
        return $eligible[0];
    }

    private function buildSubtitle(int $minAmount, int $maxAmount, ?int $estimatedFee): string
    {
        $parts = ['Min. Rp ' . number_format($minAmount, 0, ',', '.')];
        if ($estimatedFee !== null) {
            $parts[] = $estimatedFee === 0
                ? 'Tanpa biaya admin'
                : 'Biaya admin ~Rp ' . number_format($estimatedFee, 0, ',', '.');
        }
        return implode(' | ', $parts);
    }

    private function formatFeeLabel(array $channel, ?int $estimatedFee): string
    {
        if ($estimatedFee === null) {
            return 'Dihitung oleh gateway';
        }
        if ($estimatedFee === 0) {
            return 'Rp 0';
        }
        return 'Rp ' . number_format($estimatedFee, 0, ',', '.');
    }
}
