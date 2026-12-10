@extends('layout')

@section('title', 'Histori Penjualan Akun Premium')

@section('content')

@if($error = Session::get('error'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: "Gagal", text: @json($error), icon: "error" });
        }
    });
</script>
@endif

<div class="dash-card">
    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-stretch align-items-xl-center pb-3 mb-4 border-bottom" style="gap: 14px;">
        <div>
            <h1 class="h4 font-weight-bold text-dark mb-1">Histori Penjualan Akun Premium</h1>
            <p class="text-muted small mb-0">Pantau transaksi akun terjual dan detail log status pembayaran.</p>
        </div>

        <!-- Filter Form -->
        <form action="{{ route('premium.histori.index') }}" method="GET" class="d-flex flex-column flex-sm-row flex-wrap align-items-stretch align-items-sm-center" style="gap: 8px;">
            <input type="date" class="form-control" id="start_date" name="start_date" aria-label="Tanggal Mulai" value="{{ request('start_date') }}" style="min-height: 44px; border-radius: 10px; width: auto;">
            <span class="text-muted small font-weight-bold text-center">s/d</span>
            <input type="date" class="form-control" id="end_date" name="end_date" aria-label="Tanggal Selesai" value="{{ request('end_date') }}" style="min-height: 44px; border-radius: 10px; width: auto;">

            @if($user->role_id == 1)
            <select name="status" class="form-control" aria-label="Filter Status" style="min-height: 44px; border-radius: 10px; width: auto;">
                <option value="">-- Semua Status --</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="success" {{ request('status') == 'success' ? 'selected' : '' }}>Success</option>
                <option value="expired" {{ request('status') == 'expired' ? 'selected' : '' }}>Expired</option>
                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
            @endif

            <div class="d-flex" style="gap: 8px;">
                <button type="submit" class="btn font-weight-bold text-white flex-grow-1 flex-sm-grow-0 px-3" style="min-height: 44px; border-radius: 10px; background: #5417d7;">
                    <i class="bi bi-funnel-fill mr-1" aria-hidden="true"></i> Filter
                </button>
                @if(request('start_date') || request('end_date') || request('status'))
                    <a href="{{ route('premium.histori.index') }}" class="btn btn-outline-secondary font-weight-bold flex-grow-1 flex-sm-grow-0 px-3" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Mobile Card List (< 768px) -->
    <div class="d-md-none mobile-card-list">
        @if($user->role_id == 1)
            @forelse($orders as $item)
                @php
                    $gw = strtolower($item->payment_gateway ?? 'midtrans');
                    $pemb = $item->pembayaran->first();
                    $methodName = $pemb->metode_pembayaran ?? ($item->gateway_reference ? 'TriPay' : '-');
                @endphp
                <div class="mobile-data-card">
                    <div class="mobile-data-card-head">
                        <div style="min-width: 0;">
                            <code class="font-weight-bold" style="color: #4312ad;">{{ $item->order_id }}</code>
                            <div class="small text-muted">{{ $item->created_at->format('d-m-Y H:i') }}</div>
                        </div>
                        <div class="flex-shrink-0">
                            @if($item->status->value == 'pending')
                                <span class="dash-badge dash-badge-warning">PENDING</span>
                            @elseif($item->status->value == 'success')
                                <span class="dash-badge dash-badge-success">SUCCESS</span>
                            @elseif($item->status->value == 'expired')
                                <span class="dash-badge" style="background: #f1f5f9; color: #475569;">EXPIRED</span>
                            @else
                                <span class="dash-badge dash-badge-danger">{{ strtoupper($item->status->value) }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Paket</span>
                        <span class="mobile-data-card-value">{{ $item->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? '-' }} ({{ $item->varianLayanan?->nama_varian ?? '-' }})</span>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Akun</span>
                        <span class="mobile-data-card-value"><code>{{ $item->stokAkun->email_username ?? '-' }}</code></span>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Pembeli</span>
                        <span class="mobile-data-card-value font-weight-normal">{{ $item->customer->user->name ?? '-' }}</span>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Nominal</span>
                        <span class="mobile-data-card-value" style="color: #4312ad;">Rp {{ number_format($item->harga_saat_beli ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Gateway</span>
                        <span class="mobile-data-card-value small">{{ strtoupper($gw) }} ({{ strtoupper($methodName) }})</span>
                    </div>
                    <div class="mobile-data-card-actions">
                        <button type="button" class="btn btn-outline-primary font-weight-bold" style="border-radius: 10px;" data-order="{{ json_encode($item) }}" onclick="viewStatusLogsFromEl(this)">
                            <i class="bi bi-info-circle" aria-hidden="true"></i> Detail &amp; Log
                        </button>
                        @if($item->status->value == 'pending')
                        <button type="button" class="btn font-weight-bold text-white" style="border-radius: 10px; background: #5417d7;" onclick="checkPaymentStatusManual('{{ $item->order_id }}')">
                            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Cek Status
                        </button>
                        @endif
                        @if($item->isAwaitingStockFulfillment())
                        <button type="button" class="btn font-weight-bold text-white" style="border-radius: 10px; background: #15803D;" onclick="fulfillOutOfStockManual('{{ $item->order_id }}', this)">
                            <i class="bi bi-box-seam-fill" aria-hidden="true"></i> Penuhi Stok
                        </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4">Belum ada order premium.</div>
            @endforelse
        @else
            @forelse($orders as $item)
                <div class="mobile-data-card">
                    <div class="mobile-data-card-head">
                        <div style="min-width: 0;">
                            <code class="font-weight-bold" style="color: #4312ad;">{{ $item->order_id }}</code>
                            <div class="small text-muted">{{ $item->created_at ? $item->created_at->format('d-m-Y H:i') : '-' }}</div>
                        </div>
                        <span class="font-weight-bold" style="color: #15803d;">Rp {{ number_format($item->harga_saat_beli ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Paket</span>
                        <span class="mobile-data-card-value">{{ $item->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? '-' }} - {{ $item->varianLayanan?->tipeLayanan?->nama_tipe ?? '-' }} ({{ $item->varianLayanan?->nama_varian ?? '-' }})</span>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Akun / Akses</span>
                        <span class="mobile-data-card-value">
                            @if($item->stokAkun)
                                <code>{{ $item->stokAkun->email_username }}</code>
                            @elseif($item->isAwaitingStockFulfillment())
                                <span class="dash-badge dash-badge-warning">Menunggu Stok</span>
                                <button type="button" class="btn btn-sm font-weight-bold text-white ml-1" style="background: #15803D; border-radius: 8px;" onclick="fulfillOutOfStockManual('{{ $item->order_id }}', this)">
                                    Penuhi Stok
                                </button>
                            @else
                                <span class="dash-badge dash-badge-info">Produk Digital</span>
                            @endif
                        </span>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Pembeli</span>
                        <span class="mobile-data-card-value font-weight-normal">{{ $item->customer->user->name ?? '-' }}</span>
                    </div>
                    <div class="mobile-data-card-actions">
                        <button type="button" class="btn btn-outline-primary font-weight-bold" style="border-radius: 10px;" data-order="{{ json_encode($item) }}" onclick="viewStatusLogsFromEl(this)">
                            <i class="bi bi-info-circle" aria-hidden="true"></i> Lihat Detail Transaksi
                        </button>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4">Belum ada penjualan yang selesai.</div>
            @endforelse
        @endif
    </div>

    <!-- Desktop Table (>= 768px) -->
    <div class="d-none d-md-block dash-table-wrapper">
        <table class="dash-table" id="table-1">
            <thead>
                <tr>
                    <th>No</th>
                    <th>{{ $user->role_id == 1 ? 'Tanggal Order' : 'Tanggal Terjual' }}</th>
                    <th>Order ID</th>
                    <th>Paket Layanan</th>
                    @if($user->role_id == 1)
                    <th>Gateway</th>
                    @endif
                    <th>Username / Email Akun</th>
                    <th>Pembeli</th>
                    <th>Nominal</th>
                    @if($user->role_id == 1)
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @if($user->role_id == 1)
                    @forelse($orders as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="text-nowrap small">{{ $item->created_at->format('d-m-Y H:i') }}</td>
                        <td>
                            <button type="button" class="btn btn-link p-0 font-weight-bold text-left" style="color: #4312ad;" data-order="{{ json_encode($item) }}" onclick="viewStatusLogsFromEl(this)">
                                <code>{{ $item->order_id }}</code>
                            </button>
                        </td>
                        <td>{{ $item->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? '-' }} - {{ $item->varianLayanan?->tipeLayanan?->nama_tipe ?? '-' }} ({{ $item->varianLayanan?->nama_varian ?? '-' }})</td>
                        <td>
                            @php
                                $gw = strtolower($item->payment_gateway ?? 'midtrans');
                                $pemb = $item->pembayaran->first();
                                $methodName = $pemb->metode_pembayaran ?? ($item->gateway_reference ? 'TriPay' : '-');
                            @endphp
                            @if($gw === 'tripay')
                                <span class="badge badge-dark">TriPay</span>
                            @elseif($gw === 'pakasir')
                                <span class="dash-badge dash-badge-info">Pakasir</span>
                            @else
                                <span class="dash-badge dash-badge-info">Midtrans</span>
                            @endif
                            <br><small class="text-muted">{{ strtoupper($methodName) }}</small>
                        </td>
                        <td><code>{{ $item->stokAkun->email_username ?? '-' }}</code></td>
                        <td>{{ $item->customer->user->name ?? '-' }} <small class="text-muted d-block">{{ $item->customer->user->email ?? '-' }}</small></td>
                        <td class="font-weight-bold text-nowrap">Rp {{ number_format($item->harga_saat_beli ?? 0, 0, ',', '.') }}</td>
                        <td>
                            @if($item->status->value == 'pending')
                                <span class="dash-badge dash-badge-warning">PENDING</span>
                            @elseif($item->status->value == 'success')
                                <span class="dash-badge dash-badge-success">SUCCESS</span>
                            @elseif($item->status->value == 'expired')
                                <span class="dash-badge" style="background: #f1f5f9; color: #475569;">EXPIRED</span>
                            @else
                                <span class="dash-badge dash-badge-danger">{{ strtoupper($item->status->value) }}</span>
                            @endif
                        </td>
                        <td class="text-center text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" title="Detail & Riwayat" aria-label="Detail & Riwayat {{ $item->order_id }}" data-order="{{ json_encode($item) }}" onclick="viewStatusLogsFromEl(this)">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                            </button>
                            @if($item->status->value == 'pending')
                            <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold ml-1" title="Cek Status Pembayaran" aria-label="Cek Status {{ $item->order_id }}" onclick="checkPaymentStatusManual('{{ $item->order_id }}')">
                                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                            </button>
                            @endif
                            @if($item->isAwaitingStockFulfillment())
                            <button type="button" class="btn btn-sm font-weight-bold text-white ml-1" style="background: #15803D;" title="Penuhi Stok Otomatis & Cairkan Saldo" onclick="fulfillOutOfStockManual('{{ $item->order_id }}', this)">
                                <i class="bi bi-box-seam-fill" aria-hidden="true"></i> Penuhi Stok
                            </button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">Belum ada order premium.</td>
                    </tr>
                    @endforelse
                @else
                    @forelse($orders as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="text-nowrap small">{{ $item->created_at ? $item->created_at->format('d-m-Y H:i') : '-' }}</td>
                        <td>
                            <button type="button" class="btn btn-link p-0 font-weight-bold text-left" style="color: #4312ad;" data-order="{{ json_encode($item) }}" onclick="viewStatusLogsFromEl(this)">
                                <code>{{ $item->order_id }}</code>
                            </button>
                        </td>
                        <td>{{ $item->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? '-' }} - {{ $item->varianLayanan?->tipeLayanan?->nama_tipe ?? '-' }} ({{ $item->varianLayanan?->nama_varian ?? '-' }})</td>
                        <td>
                            @if($item->stokAkun)
                                <code>{{ $item->stokAkun->email_username }}</code>
                            @elseif($item->isAwaitingStockFulfillment())
                                <span class="dash-badge dash-badge-warning">Menunggu Stok</span>
                                <button type="button" class="btn btn-sm font-weight-bold text-white ml-1" style="background: #15803D; border-radius: 8px;" onclick="fulfillOutOfStockManual('{{ $item->order_id }}', this)">
                                    Penuhi Stok
                                </button>
                            @else
                                <span class="dash-badge dash-badge-info">Produk Digital</span>
                            @endif
                        </td>
                        <td>{{ $item->customer->user->name ?? '-' }} <small class="text-muted d-block">{{ $item->customer->user->email ?? '-' }}</small></td>
                        <td class="font-weight-bold text-nowrap">Rp {{ number_format($item->harga_saat_beli ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada penjualan yang selesai.</td>
                    </tr>
                    @endforelse
                @endif
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Riwayat Perubahan Status & Detail Pembayaran -->
<div class="modal fade" id="statusLogsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable text-dark" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Detail Riwayat &amp; Status Transaksi</h5>
                <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="mb-4">
                    <div class="row">
                        <div class="col-12 col-md-6 mb-4 mb-md-0">
                            <h6 class="font-weight-bold text-uppercase small text-muted mb-2">Informasi Transaksi</h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="pl-0 font-weight-bold" style="width: 135px;">Order ID</td>
                                    <td>: <code id="modal-order-id" style="word-break: break-all;"></code></td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-weight-bold">Payment Gateway</td>
                                    <td>: <span id="modal-gateway" class="badge"></span></td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-weight-bold">Gateway Ref</td>
                                    <td>: <code id="modal-gateway-ref" class="text-muted" style="word-break: break-all;">-</code></td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-weight-bold">Metode Bayar</td>
                                    <td>: <span id="modal-method" class="text-muted">-</span></td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-weight-bold">Nominal Tagihan</td>
                                    <td>: <span id="modal-amount" class="font-weight-bold text-dark"></span></td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-weight-bold">Batas Bayar</td>
                                    <td>: <span id="modal-expired-at" class="text-muted">-</span></td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-weight-bold">Status Terkini</td>
                                    <td>: <span id="modal-status-terkini" class="badge"></span></td>
                                </tr>
                            </table>
                            @if($user->role_id == 1)
                            <div class="mt-3" id="modal-check-status-container"></div>
                            @endif
                        </div>
                        <div class="col-12 col-md-6 pt-3 pt-md-0 border-top border-md-top-0" id="modal-wa-section">
                            <h6 class="font-weight-bold text-uppercase small text-muted mb-2">Status WhatsApp</h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="pl-0 font-weight-bold" style="width: 135px;">Terkirim Pada</td>
                                    <td>: <span id="modal-wa-sent-at" class="text-muted">-</span></td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-weight-bold">Jumlah Retry</td>
                                    <td>: <span id="modal-wa-retry-count" class="font-weight-bold">0</span> kali</td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-weight-bold">Retry Terakhir</td>
                                    <td>: <span id="modal-wa-last-retry-at" class="text-muted">-</span></td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-weight-bold">Response API</td>
                                    <td>: <small id="modal-wa-response" class="text-monospace text-muted" style="word-break: break-all;">-</small></td>
                                </tr>
                            </table>
                            <div class="mt-2" id="modal-retry-btn-container"></div>
                        </div>
                    </div>
                </div>

                <hr>

                <div>
                    <h6 class="font-weight-bold text-uppercase small text-muted mb-3">Riwayat Perubahan Status</h6>
                    <div class="dash-table-wrapper rounded border">
                        <table class="dash-table mb-0">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Status Lama</th>
                                    <th>Status Baru</th>
                                    <th>Sumber</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="modal-log-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    let currentModalOrderId = null;

    function viewStatusLogsFromEl(btn) {
        try {
            const payload = JSON.parse(btn.getAttribute('data-order') || '{}');
            viewStatusLogs(payload);
        } catch (e) {
            // ignore malformed JSON
        }
    }

    function viewStatusLogs(pembelian) {
        if (!pembelian) return;

        currentModalOrderId = pembelian.order_id;
        document.getElementById('modal-order-id').innerText = pembelian.order_id;

        const gateway = (pembelian.payment_gateway || 'midtrans').toLowerCase();
        const gatewayBadge = document.getElementById('modal-gateway');
        gatewayBadge.className = 'badge';
        if (gateway === 'tripay') {
            gatewayBadge.classList.add('badge-dark');
            gatewayBadge.innerText = 'TRIPAY';
        } else if (gateway === 'pakasir') {
            gatewayBadge.classList.add('badge-primary');
            gatewayBadge.innerText = 'PAKASIR';
        } else {
            gatewayBadge.classList.add('badge-info');
            gatewayBadge.innerText = 'MIDTRANS';
        }

        document.getElementById('modal-gateway-ref').innerText = pembelian.gateway_reference || '-';

        const pembayaran = (pembelian.pembayaran || [])[0] || null;
        document.getElementById('modal-method').innerText = pembayaran && pembayaran.metode_pembayaran ? pembayaran.metode_pembayaran.toUpperCase() : (pembelian.gateway_reference ? 'TriPay' : '-');
        document.getElementById('modal-amount').innerText = 'Rp ' + Number(pembelian.harga_saat_beli || 0).toLocaleString('id-ID');

        if (pembelian.reserved_until) {
            const expDate = new Date(pembelian.reserved_until);
            document.getElementById('modal-expired-at').innerText = expDate.toLocaleString('id-ID');
        } else {
            document.getElementById('modal-expired-at').innerText = '-';
        }

        const statusBadge = document.getElementById('modal-status-terkini');
        statusBadge.className = 'dash-badge';
        const currentStatus = (pembelian.status && (pembelian.status.value || pembelian.status) || '').toLowerCase();
        statusBadge.innerText = currentStatus.toUpperCase();

        if (currentStatus === 'success') {
            statusBadge.classList.add('dash-badge-success');
        } else if (currentStatus === 'pending') {
            statusBadge.classList.add('dash-badge-warning');
        } else if (currentStatus === 'expired') {
            statusBadge.classList.add('dash-badge-info');
        } else {
            statusBadge.classList.add('dash-badge-danger');
        }

        const checkStatusContainer = document.getElementById('modal-check-status-container');
        if (checkStatusContainer) {
            checkStatusContainer.textContent = '';
            if ({{ Auth::user()->role_id == 1 ? 'true' : 'false' }}) {
                const syncBtn = document.createElement('button');
                syncBtn.type = 'button';
                syncBtn.className = 'btn btn-sm btn-outline-primary font-weight-bold btn-block';
                syncBtn.style.minHeight = '40px';
                syncBtn.textContent = `Cek Status Pembayaran (Sync ${gateway.toUpperCase()})`;
                syncBtn.addEventListener('click', () => checkPaymentStatusManual(pembelian.order_id));
                checkStatusContainer.appendChild(syncBtn);
            }
        }

        const waSection = document.getElementById('modal-wa-section');
        const retryBtnContainer = document.getElementById('modal-retry-btn-container');

        if (pembayaran) {
            waSection.style.display = 'block';

            if (pembayaran.wa_sent_at) {
                const sentDate = new Date(pembayaran.wa_sent_at);
                document.getElementById('modal-wa-sent-at').innerText = sentDate.toLocaleString('id-ID');
            } else {
                document.getElementById('modal-wa-sent-at').innerHTML = '<span class="dash-badge dash-badge-danger">Gagal / Belum Terkirim</span>';
            }

            document.getElementById('modal-wa-retry-count').innerText = pembayaran.wa_retry_count || 0;

            if (pembayaran.wa_last_retry_at) {
                const retryDate = new Date(pembayaran.wa_last_retry_at);
                document.getElementById('modal-wa-last-retry-at').innerText = retryDate.toLocaleString('id-ID');
            } else {
                document.getElementById('modal-wa-last-retry-at').innerText = '-';
            }

            document.getElementById('modal-wa-response').innerText = pembayaran.wa_response || '-';

            if (currentStatus === 'success' && {{ Auth::user()->role_id == 1 ? 'true' : 'false' }}) {
                retryBtnContainer.innerHTML = `
                    <button type="button" class="btn btn-sm font-weight-bold btn-block text-white" style="min-height: 40px; background: #5417d7;" onclick="retryWhatsapp(${pembayaran.id_pembayaran})">
                        <i class="bi bi-whatsapp mr-1"></i> Kirim Ulang WA
                    </button>
                `;
            } else if (currentStatus === 'success') {
                retryBtnContainer.innerHTML = '<small class="text-muted">Hubungi admin jika perlu pengiriman ulang notifikasi WA.</small>';
            } else {
                retryBtnContainer.innerHTML = '<small class="text-muted">Retry WA hanya tersedia untuk transaksi sukses.</small>';
            }
        } else {
            waSection.style.display = 'none';
            retryBtnContainer.innerHTML = '';
        }

        const logs = pembelian.logs || [];
        const tbody = document.getElementById('modal-log-body');
        tbody.innerHTML = '';

        if (logs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat perubahan status untuk transaksi ini.</td></tr>';
        } else {
            logs.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));

            logs.forEach(log => {
                const tr = document.createElement('tr');
                const date = new Date(log.created_at);
                const formattedDate = date.toLocaleString('id-ID', {
                    day: '2-digit', month: '2-digit', year: 'numeric',
                    hour: '2-digit', minute: '2-digit', second: '2-digit'
                });

                const oldStatus = log.status_lama ? log.status_lama.toUpperCase() : 'NULL';
                const oldBadgeClass = log.status_lama === 'success' ? 'dash-badge-success' :
                                      (log.status_lama === 'pending' ? 'dash-badge-warning' :
                                      (log.status_lama === 'expired' ? 'dash-badge-info' :
                                      (log.status_lama ? 'dash-badge-danger' : '')));

                const newStatus = log.status_baru ? log.status_baru.toUpperCase() : 'NULL';
                const newBadgeClass = log.status_baru === 'success' ? 'dash-badge-success' :
                                      (log.status_baru === 'pending' ? 'dash-badge-warning' :
                                      (log.status_baru === 'expired' ? 'dash-badge-info' : 'dash-badge-danger'));

                const tdDate = document.createElement('td');
                tdDate.className = 'text-nowrap small';
                tdDate.textContent = formattedDate;

                const tdOld = document.createElement('td');
                const spanOld = document.createElement('span');
                spanOld.className = `dash-badge ${oldBadgeClass}`;
                spanOld.textContent = oldStatus;
                tdOld.appendChild(spanOld);

                const tdNew = document.createElement('td');
                const spanNew = document.createElement('span');
                spanNew.className = `dash-badge ${newBadgeClass}`;
                spanNew.textContent = newStatus;
                tdNew.appendChild(spanNew);

                const tdSrc = document.createElement('td');
                const spanSrc = document.createElement('span');
                spanSrc.className = 'dash-badge dash-badge-info';
                spanSrc.textContent = log.sumber_perubahan || '-';
                tdSrc.appendChild(spanSrc);

                const tdNote = document.createElement('td');
                tdNote.className = 'text-muted small';
                tdNote.textContent = log.keterangan || '-';

                tr.append(tdDate, tdOld, tdNew, tdSrc, tdNote);
                tbody.appendChild(tr);
            });
        }

        if (typeof jQuery !== 'undefined') {
            jQuery('#statusLogsModal').modal('show');
        }
    }

    function checkPaymentStatusManual(orderId) {
        Swal.fire({
            title: 'Cek Status Pembayaran?',
            text: `Sistem akan memverifikasi status order ${orderId} secara langsung ke gateway server.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#5417d7',
            cancelButtonColor: '#4b5563',
            confirmButtonText: 'Ya, Cek Sekarang',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memverifikasi...',
                    text: 'Menghubungi server payment gateway...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                fetch(`/premium/order/${orderId}/check-status`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json().then(data => ({ status: response.status, body: data })))
                .then(res => {
                    if (res.status === 200 && res.body.success) {
                        Swal.fire({
                            title: 'Status Disinkronkan',
                            text: `${res.body.message} Status terkini: ${String(res.body.status).toUpperCase()}`,
                            icon: 'success',
                            confirmButtonColor: '#5417d7'
                        });
                        const badge = document.getElementById('modal-status-badge');
                        if (badge && res.body.status) {
                            badge.innerText = String(res.body.status).toUpperCase();
                        }
                        if (window.LpLive) window.LpLive.toast('Status order #' + orderId.slice(-6) + ' diperbarui ke ' + String(res.body.status).toUpperCase(), 'success');
                    } else {
                        Swal.fire({
                            title: 'Gagal Verifikasi',
                            text: res.body.message || 'Terjadi kesalahan saat memverifikasi status.',
                            icon: 'error',
                            confirmButtonColor: '#5417d7'
                        });
                    }
                })
                .catch(() => {
                    Swal.fire({
                        title: 'Error',
                        text: 'Terjadi kegagalan jaringan saat memproses.',
                        icon: 'error',
                        confirmButtonColor: '#5417d7'
                    });
                });
            }
        });
    }

    function retryWhatsapp(id_pembayaran) {
        Swal.fire({
            title: 'Kirim Ulang WhatsApp?',
            text: 'Apakah Anda yakin ingin memicu ulang pengiriman notifikasi WhatsApp invoice ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#5417d7',
            cancelButtonColor: '#4b5563',
            confirmButtonText: 'Ya, Kirim',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memproses...',
                    text: 'Sedang mengirim permintaan...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                fetch(`/premium/pembayaran/${id_pembayaran}/retry-wa`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json().then(data => ({ status: response.status, body: data })))
                .then(res => {
                    if (res.status === 200 && res.body.success) {
                        const retryEl = document.getElementById('modal-wa-retry-count');
                        if (retryEl && res.body.wa_retry_count !== undefined) retryEl.innerText = res.body.wa_retry_count;
                        Swal.fire({
                            title: 'Berhasil',
                            text: res.body.message,
                            icon: 'success',
                            confirmButtonColor: '#5417d7'
                        });
                        if (window.LpLive) window.LpLive.toast('Notifikasi WA berhasil dikirim ulang.', 'success');
                    } else {
                        Swal.fire({
                            title: 'Gagal',
                            text: res.body.message || 'Terjadi kesalahan saat memproses pengiriman ulang.',
                            icon: 'error',
                            confirmButtonColor: '#5417d7'
                        });
                    }
                })
                .catch(() => {
                    Swal.fire({
                        title: 'Error',
                        text: 'Terjadi kegagalan jaringan/koneksi saat memproses.',
                        icon: 'error',
                        confirmButtonColor: '#5417d7'
                    });
                });
            }
        });
    }

    function fulfillOutOfStockManual(orderId, triggerBtn) {
        Swal.fire({
            title: 'Penuhi Stok Otomatis?',
            text: `Sistem akan mengambil 1 stok tersedia untuk order ${orderId}, mengirim kredensial ke pembeli, dan mencairkan saldo toko.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#15803D',
            cancelButtonColor: '#4b5563',
            confirmButtonText: 'Ya, Penuhi Stok',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;
            const runFn = window.LpGuard ? window.LpGuard.runLocked : function (_, __, fn) { return fn(); };
            runFn('fulfill_' + orderId, { button: triggerBtn || null, loadingText: 'Memproses...' }, async function (helpers) {
                const res = await fetch(`/premium/order/${encodeURIComponent(orderId)}/fulfill-stock`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    if (triggerBtn) {
                        helpers.keepLocked();
                        triggerBtn.classList.remove('btn-success');
                        triggerBtn.style.background = '#DCFCE7';
                        triggerBtn.style.color = '#15803D';
                        triggerBtn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Terpenuhi';
                    }
                    Swal.fire({ title: 'Berhasil', text: data.message, icon: 'success', confirmButtonColor: '#15803D' });
                    if (window.LpLive) window.LpLive.toast('Stok terpenuhi & saldo toko dicairkan.', 'success');
                } else {
                    Swal.fire({ title: 'Belum Dapat Dipenuhi', text: data.message || 'Gagal memenuhi stok.', icon: 'warning', confirmButtonColor: '#5417d7' });
                }
            });
        });
    }

    // Smart Live Polling Histori Penjualan (deteksi order baru masuk tanpa refresh paksa)
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.LpLive) return;
        let lastTotal = {{ $orders->count() }};
        let lastHistHash = null;
        window.LpLive.poll({
            id: 'histori_penjualan_live',
            url: @json(route('live.histori')),
            intervalMs: 12000,
            maxIntervalMs: 30000,
            pauseWhenModalOpen: true,
            pauseWhenTyping: true,
            onData: function (data) {
                if (!data) return false;
                if (lastHistHash === data.hash) return false;
                const isFirst = lastHistHash === null;
                lastHistHash = data.hash;
                if (!isFirst && typeof data.total_count === 'number' && data.total_count > lastTotal) {
                    const diff = data.total_count - lastTotal;
                    window.LpLive.toast(diff + ' transaksi baru tercatat di Histori Penjualan.', 'info');
                }
                if (typeof data.total_count === 'number') lastTotal = data.total_count;
                return !isFirst;
            }
        });
    });
</script>
@endsection
