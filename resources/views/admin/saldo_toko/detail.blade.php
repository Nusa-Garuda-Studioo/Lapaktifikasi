@extends('layout')

@section('title', 'Detail Saldo & Mutasi: ' . $toko->nama_toko)

@section('content')

@if($success = Session::get('success'))
<script>
    Swal.fire({ title: "Berhasil", text: "{{ $success }}", icon: "success" });
</script>
@endif

@if($error = Session::get('error'))
<script>
    Swal.fire({ title: "Gagal", text: "{{ $error }}", icon: "error" });
</script>
@endif

<div class="row">
    <!-- Shop Information & Withdraw Form -->
    <div class="col-md-4">
        <div class="card card-hero">
            <div class="card-header bg-dark text-white p-4">
                <div class="card-icon">
                    <i class="fas fa-wallet"></i>
                </div>
                <h5 class="mb-1">Saldo Toko Saat Ini</h5>
                <h3 id="live-admin-saldo-val">Rp {{ number_format($toko->saldo, 0, ',', '.') }}</h3>
                <div class="card-description">Toko: {{ $toko->nama_toko }}</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h4>Withdraw Manual (Potong Saldo)</h4>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible show fade">
                        <div class="alert-body">
                            <strong>Gagal proses:</strong>
                            <ul class="mb-0 mt-1 pl-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form action="{{ url('saldo_toko/withdraw/' . $toko->id_toko) }}" method="POST" id="lp-withdraw-form">
                    @csrf
                    <div class="form-group">
                        <label for="nominal">Nominal Penarikan (Rp)</label>
                        <input type="number" min="1" max="{{ $toko->saldo }}" class="form-control" id="nominal" name="nominal" placeholder="Contoh: 50000" value="{{ old('nominal') }}" required>
                        <small class="form-text text-muted" id="live-admin-saldo-max">
                            Maksimal penarikan: Rp {{ number_format($toko->saldo, 0, ',', '.') }}
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="keterangan">Keterangan Penarikan</label>
                        <input type="text" class="form-control" id="keterangan" name="keterangan" placeholder="Contoh: Transfer Bank Mandiri Mandra" value="{{ old('keterangan') }}" required>
                    </div>

                    <button type="submit" id="lp-withdraw-btn" class="btn btn-danger btn-block" data-loading-text="Memproses Withdraw..." {{ $toko->saldo <= 0 ? 'disabled' : '' }}>
                        <i class="fas fa-minus-circle mr-1"></i> Proses Potong Saldo
                    </button>
                </form>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const wForm = document.getElementById('lp-withdraw-form');
                if (wForm) {
                    let confirmedOnce = false;
                    wForm.addEventListener('submit', function (e) {
                        if (confirmedOnce) return;
                        e.preventDefault();
                        const nom = Number(document.getElementById('nominal')?.value || 0);
                        const ket = (document.getElementById('keterangan')?.value || '').trim();
                        if (!nom || nom < 1 || !ket) {
                            wForm.reportValidity();
                            return;
                        }
                        const rp = window.LpLive ? window.LpLive.formatRupiah(nom) : ('Rp ' + nom);
                        const confirmMsg = 'Potong saldo toko "{{ addslashes($toko->nama_toko) }}" sebesar ' + rp + ' dengan keterangan "' + ket + '"?';
                        if (window.Swal) {
                            window.Swal.fire({
                                title: 'Konfirmasi Potong Saldo',
                                text: confirmMsg,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#B91C1C',
                                confirmButtonText: 'Ya, Potong Saldo',
                                cancelButtonText: 'Batal'
                            }).then(function (r) {
                                if (r.isConfirmed) {
                                    confirmedOnce = true;
                                    wForm.requestSubmit ? wForm.requestSubmit() : wForm.submit();
                                }
                            });
                        } else if (window.confirm(confirmMsg)) {
                            confirmedOnce = true;
                            wForm.submit();
                        }
                    });
                }

                if (window.LpLive) {
                    let lastSaldoHash = null;
                    window.LpLive.poll({
                        id: 'admin_saldo_toko_live',
                        url: @json(route('live.mutasi', ['id_toko' => $toko->id_toko])),
                        intervalMs: 12000,
                        maxIntervalMs: 30000,
                        pauseWhenModalOpen: true,
                        pauseWhenTyping: true,
                        onData: function (data) {
                            if (!data || lastSaldoHash === data.hash) return false;
                            const isFirst = lastSaldoHash === null;
                            lastSaldoHash = data.hash;
                            const saldoEl = document.getElementById('live-admin-saldo-val');
                            const maxEl = document.getElementById('live-admin-saldo-max');
                            const nomInput = document.getElementById('nominal');
                            const fmt = window.LpLive.formatRupiah(data.saldo);
                            if (saldoEl && saldoEl.textContent.trim() !== fmt) {
                                saldoEl.textContent = fmt;
                                saldoEl.classList.add('lp-flash-updated');
                                if (!isFirst) window.LpLive.toast('Saldo toko diperbarui ke ' + fmt, 'info');
                            }
                            if (maxEl) maxEl.textContent = 'Maksimal penarikan: ' + fmt;
                            if (nomInput) nomInput.max = String(data.saldo);
                            return !isFirst;
                        }
                    });
                }
            });
        </script>
    </div>

    <!-- Mutation Ledger History -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Riwayat Mutasi Saldo</h4>
                <a href="{{ url('saldo_toko') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped" id="table-1">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Tipe</th>
                                <th>Nominal</th>
                                <th>Saldo Akhir</th>
                                <th>Keterangan</th>
                                <th>Petugas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($mutasi as $log)
                            <tr>
                                <td>
                                    {{ $log->created_at ? $log->created_at->format('d M Y H:i') : '-' }}
                                </td>
                                <td>
                                    @if($log->tipe == 'kredit_penjualan')
                                        <span class="badge badge-success">Kredit Penjualan</span>
                                    @elseif($log->tipe == 'potong_withdraw')
                                        <span class="badge badge-danger">Potong Withdraw</span>
                                    @elseif($log->tipe == 'penyesuaian_admin')
                                        <span class="badge badge-warning">Penyesuaian Admin</span>
                                    @else
                                        <span class="badge badge-secondary">{{ $log->tipe }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-{{ $log->nominal > 0 ? 'success' : 'danger' }} font-weight-bold">
                                        {{ $log->nominal > 0 ? '+' : '' }}Rp {{ number_format($log->nominal, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td>
                                    Rp {{ number_format($log->saldo_akhir, 0, ',', '.') }}
                                </td>
                                <td>{{ $log->keterangan ?? '-' }}</td>
                                <td>
                                    @if($log->tipe == 'kredit_penjualan')
                                        <small class="text-muted">Sistem</small>
                                    @else
                                        <small class="text-muted">{{ $log->dibuatOleh->name ?? 'Admin' }}</small>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Belum ada riwayat mutasi saldo untuk toko ini.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
