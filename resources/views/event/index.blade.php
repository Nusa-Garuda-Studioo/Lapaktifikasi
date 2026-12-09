@extends('layout')

@section('title', 'Event & Promo Tanggal Kembar')

@section('content')
<div class="shop-container" style="max-width: 1140px; margin: 0 auto;">
    <div class="mb-4">
        <h1 class="h3 font-weight-bold mb-1" style="color: #111827;">Event &amp; Promo Spesial</h1>
        <p class="mb-0" style="color: #4B5563; font-size: 0.92rem;">
            Temukan promo Tanggal Kembar, Payday Sale, Flash Sale harga coret, dan Voucher Drop terjadwal.
        </p>
    </div>

    @if(session('success'))
        <div class="alert border-0 rounded-lg mb-4" role="status" style="background: #F0FDF4; color: #15803D; font-weight: 600;">
            <i class="bi bi-check-circle-fill mr-1" aria-hidden="true"></i> {{ session('success') }}
        </div>
    @endif

    @if($liveEvents->isNotEmpty())
        <section class="mb-5" aria-label="Event Sedang Berlangsung">
            <h2 class="h5 font-weight-bold mb-3" style="color: #111827;">Sedang Berlangsung</h2>
            <div class="row">
                @foreach($liveEvents as $ev)
                <div class="col-12 col-md-6 mb-3">
                    <article class="bg-white border rounded-xl p-4 h-100 d-flex flex-column justify-content-between" style="border-radius: 16px; border-left: 5px solid {{ $ev->accent_color ?: '#5417D7' }} !important;">
                        <div>
                            <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                                <span style="padding: 4px 10px; border-radius: 999px; background: #F0FDF4; color: #15803D; font-size: 0.75rem; font-weight: 700;">Live Sekarang</span>
                                <span style="padding: 4px 10px; border-radius: 999px; background: #F8FAFC; border: 1px solid #E5E7EB; color: #4B5563; font-size: 0.75rem; font-weight: 600;">{{ $ev->tipeLabel() }}</span>
                            </div>
                            <h3 class="h5 font-weight-bold mb-1" style="color: #111827;">{{ $ev->nama_event }}</h3>
                            @if($ev->tagline)
                                <p class="small mb-3" style="color: #4B5563;">{{ $ev->tagline }}</p>
                            @endif
                            <div class="small mb-3" style="color: #4B5563;">
                                <strong>{{ $ev->approved_items_count }}</strong> Produk Flash Sale | <strong>{{ $ev->vouchers_count }}</strong> Voucher Drop
                                <div class="mt-1">Berakhir: {{ $ev->selesai_pada?->format('d M Y H:i') }} WIB</div>
                            </div>
                        </div>
                        <a href="{{ route('event.show', ['slug' => $ev->slug]) }}"
                           class="btn font-weight-bold text-white btn-block"
                           style="min-height: 44px; border-radius: 10px; background: #5417D7; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                            Belanja Promo Sekarang <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>
                @endforeach
            </div>
        </section>
    @endif

    @if($upcomingEvents->isNotEmpty())
        <section class="mb-5" aria-label="Event Akan Datang">
            <h2 class="h5 font-weight-bold mb-3" style="color: #111827;">Segera Hadir (Teaser)</h2>
            <div class="row">
                @foreach($upcomingEvents as $ev)
                @php $isReminded = in_array($ev->id_event, $remindedIds, true); @endphp
                <div class="col-12 col-md-6 mb-3">
                    <article class="bg-white border rounded-xl p-4 h-100 d-flex flex-column justify-content-between" style="border-radius: 16px;">
                        <div>
                            <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                                <span style="padding: 4px 10px; border-radius: 999px; background: #EDE9FE; color: #4312AD; font-size: 0.75rem; font-weight: 700;">Akan Datang</span>
                                <span style="padding: 4px 10px; border-radius: 999px; background: #F8FAFC; border: 1px solid #E5E7EB; color: #4B5563; font-size: 0.75rem; font-weight: 600;">{{ $ev->tipeLabel() }}</span>
                            </div>
                            <h3 class="h5 font-weight-bold mb-1" style="color: #111827;">{{ $ev->nama_event }}</h3>
                            @if($ev->tagline)
                                <p class="small mb-2" style="color: #4B5563;">{{ $ev->tagline }}</p>
                            @endif
                            <div class="small mb-3" style="color: #4B5563;">
                                Mulai: <strong>{{ $ev->mulai_pada?->format('d M Y H:i') }} WIB</strong> | {{ $ev->reminders_count }} orang menunggu
                            </div>
                        </div>
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <a href="{{ route('event.show', ['slug' => $ev->slug]) }}" class="btn btn-outline-primary font-weight-bold flex-grow-1" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;">
                                Lihat Pratinjau
                            </a>
                            @auth
                                @if($isReminded)
                                    <form action="{{ route('event.unremind', $ev->id_event) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn font-weight-bold" style="min-height: 44px; border-radius: 10px; background: #F0FDF4; color: #15803D; border: 1px solid #BBF7D0;">
                                            <i class="bi bi-bell-fill mr-1" aria-hidden="true"></i> Pengingat Aktif
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('event.remind', $ev->id_event) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn font-weight-bold text-white" style="min-height: 44px; border-radius: 10px; background: #5417D7;">
                                            <i class="bi bi-bell mr-1" aria-hidden="true"></i> Ingatkan Saya
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login', ['redirect' => route('event.show', ['slug' => $ev->slug])]) }}" class="btn font-weight-bold text-white" style="min-height: 44px; border-radius: 10px; background: #5417D7; display: inline-flex; align-items: center;">
                                    Masuk untuk Ingatkan
                                </a>
                            @endauth
                        </div>
                    </article>
                </div>
                @endforeach
            </div>
        </section>
    @endif

    @if($liveEvents->isEmpty() && $upcomingEvents->isEmpty())
        <div class="bg-white border p-5 text-center" style="border-radius: 16px;">
            <i class="bi bi-calendar2-event d-block mb-3" style="font-size: 2.25rem; color: #4B5563;" aria-hidden="true"></i>
            <h2 class="h5 font-weight-bold mb-1" style="color: #111827;">Belum Ada Event Promo Aktif</h2>
            <p class="small mb-4" style="color: #4B5563;">Nantikan event Tanggal Kembar dan Payday Sale berikutnya. Anda tetap dapat berbelanja di katalog produk.</p>
            <a href="{{ route('premium.katalog') }}" class="btn font-weight-bold text-white px-4" style="min-height: 44px; border-radius: 10px; background: #5417D7; display: inline-flex; align-items: center;">
                Jelajahi Katalog Produk
            </a>
        </div>
    @endif
</div>
@endsection
