@auth
    @if(Auth::user()->role_id == \App\Enums\Role::ADMIN->value)
        @php
            $isMaintActive = \Illuminate\Support\Facades\Cache::remember('is_maintenance_flag', 300, function () {
                return \App\Models\SettingKomisi::value('is_maintenance');
            });
        @endphp
        @if($isMaintActive)
            <div class="bg-[#FEF3C7] border border-amber-300 rounded-2xl p-4 mb-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div class="flex items-start sm:items-center gap-3 text-[#92400E] text-sm font-semibold">
                    <i class="bi bi-tools text-lg flex-shrink-0" aria-hidden="true"></i>
                    <span><strong>Mode Maintenance Aktif:</strong> Seller dan Customer saat ini diblokir dari akses dashboard.</span>
                </div>
                <a href="{{ url('setting_komisi') }}" class="w-full sm:w-auto min-h-[44px] px-4 py-2 bg-[#92400E] hover:bg-amber-950 text-white rounded-xl text-xs font-bold whitespace-nowrap inline-flex items-center justify-center no-underline transition-colors">
                    Kelola Status
                </a>
            </div>
        @endif
    @endif

    @if(Auth::user()->role_id == \App\Enums\Role::CUSTOMER->value && !request()->routeIs('metode_pembayaran'))
        @php
            $customer = \Illuminate\Support\Facades\Cache::remember('customer_user_' . Auth::id(), 300, function () {
                return \App\Models\CustomerModel::where('user_id', Auth::id())->first();
            });
            $pendingPembelian = null;
            if ($customer) {
                $pendingPembelian = \Illuminate\Support\Facades\Cache::remember('pending_pembelian_' . $customer->id, 5, function () use ($customer) {
                    return \App\Models\Pembelian::where('id_customer', $customer->id)
                        ->where('status', \App\Enums\PembelianStatus::PENDING)
                        ->where('reserved_until', '>', now())
                        ->orderBy('created_at', 'desc')
                        ->first();
                });
            }
        @endphp
        @if($pendingPembelian)
            <div class="bg-[#FEF3C7] border border-amber-300 rounded-2xl p-4 mb-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div class="flex items-start sm:items-center gap-3 text-[#92400E] text-sm font-semibold">
                    <i class="bi bi-exclamation-triangle-fill text-lg flex-shrink-0" aria-hidden="true"></i>
                    <span>Anda memiliki transaksi pembayaran yang belum diselesaikan (Order ID: {{ $pendingPembelian->order_id }}).</span>
                </div>
                <a href="{{ route('metode_pembayaran', ['order_id' => $pendingPembelian->order_id]) }}"
                    class="w-full sm:w-auto min-h-[44px] px-4 py-2 bg-[#92400E] hover:bg-amber-950 text-white rounded-xl text-xs font-bold whitespace-nowrap inline-flex items-center justify-center no-underline transition-colors">
                    Selesaikan Pembayaran
                </a>
            </div>
        @endif
    @endif
@endauth
