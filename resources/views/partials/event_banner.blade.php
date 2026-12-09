@php
    $featuredEvent = $featuredEvent ?? app(\App\Services\EventPromoService::class)->getFeaturedBannerEvent();
@endphp

@if($featuredEvent)
@php
    $evPhase = $featuredEvent->phase();
    $isLive = $evPhase === 'live';
    $countdownTarget = $isLive ? $featuredEvent->selesai_pada : $featuredEvent->mulai_pada;
    $countdownLabel = $isLive ? 'Berakhir dalam' : 'Dimulai dalam';
    $accent = $featuredEvent->accent_color ?: '#5417D7';
@endphp
<section aria-label="Banner Event Promo {{ $featuredEvent->nama_event }}"
         class="mb-5"
         style="max-width: 1200px; margin-left: auto; margin-right: auto;">
    <div style="background: #FFFFFF; border: 1px solid #E5E7EB; border-left: 5px solid {{ $accent }}; border-radius: 16px; padding: 18px 20px; box-shadow: 0 2px 10px rgba(17, 24, 39, 0.04);">
        <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between" style="gap: 16px;">
            <div style="min-width: 0; flex: 1;">
                <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                    @if($isLive)
                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: #F0FDF4; color: #15803D; font-size: 0.75rem; font-weight: 700;">
                            <i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Sedang Berlangsung
                        </span>
                    @else
                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: #EDE9FE; color: #4312AD; font-size: 0.75rem; font-weight: 700;">
                            <i class="bi bi-calendar-event" aria-hidden="true"></i> Segera Hadir
                        </span>
                    @endif
                    <span style="display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 999px; background: #F8FAFC; border: 1px solid #E5E7EB; color: #4B5563; font-size: 0.75rem; font-weight: 600;">
                        {{ $featuredEvent->tipeLabel() }}
                    </span>
                </div>

                <h2 style="font-size: 1.15rem; font-weight: 800; color: #111827; margin: 0 0 4px 0; line-height: 1.3;">
                    {{ $featuredEvent->nama_event }}
                </h2>
                @if($featuredEvent->tagline)
                    <p style="font-size: 0.875rem; color: #4B5563; margin: 0; line-height: 1.45;">
                        {{ $featuredEvent->tagline }}
                    </p>
                @endif
            </div>

            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center" style="gap: 12px; flex-shrink: 0;">
                @if($countdownTarget)
                    <div class="lp-event-countdown"
                         data-target-iso="{{ $countdownTarget->toIso8601String() }}"
                         style="background: #F8FAFC; border: 1px solid #E5E7EB; border-radius: 12px; padding: 8px 14px; text-align: center; min-width: 158px;">
                        <div style="font-size: 0.7rem; font-weight: 700; color: #4B5563; text-transform: uppercase; letter-spacing: 0.04em;">
                            {{ $countdownLabel }}
                        </div>
                        <div class="lp-event-countdown-val" style="font-size: 1rem; font-weight: 800; color: #111827; font-variant-numeric: tabular-nums;">
                            --:--:--
                        </div>
                    </div>
                @endif

                <a href="{{ route('event.show', ['slug' => $featuredEvent->slug]) }}"
                   style="min-height: 44px; padding: 10px 18px; border-radius: 12px; background: #5417D7; color: #FFFFFF; font-size: 0.875rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px; white-space: nowrap;">
                    <span>{{ $isLive ? 'Lihat Promo Event' : 'Lihat Jadwal & Ingatkan Saya' }}</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    if (window.__lpEventCountdownInit) return;
    window.__lpEventCountdownInit = true;

    function formatRemaining(diffMs) {
        if (diffMs <= 0) return '00:00:00';
        var totalSec = Math.floor(diffMs / 1000);
        var days = Math.floor(totalSec / 86400);
        var hours = Math.floor((totalSec % 86400) / 3600);
        var mins = Math.floor((totalSec % 3600) / 60);
        var secs = totalSec % 60;
        var pad = function (n) { return String(n).padStart(2, '0'); };
        if (days > 0) {
            return days + 'h ' + pad(hours) + ':' + pad(mins) + ':' + pad(secs);
        }
        return pad(hours) + ':' + pad(mins) + ':' + pad(secs);
    }

    function tickAll() {
        var now = Date.now();
        document.querySelectorAll('.lp-event-countdown[data-target-iso]').forEach(function (el) {
            var target = Date.parse(el.getAttribute('data-target-iso'));
            var valEl = el.querySelector('.lp-event-countdown-val');
            if (!isNaN(target) && valEl) {
                valEl.textContent = formatRemaining(target - now);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tickAll);
    } else {
        tickAll();
    }
    setInterval(tickAll, 1000);
})();
</script>
@endif
