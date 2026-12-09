@props([
    'title',
    'value',
    'icon' => 'bi bi-graph-up',
    'iconBg' => 'bg-[#5417D7]',
    'badgeText' => null,
    'badgeClass' => 'text-[#15803D] bg-[#DCFCE7]',
    'subtitle' => null
])

<div class="item-stat bg-white rounded-2xl p-4 sm:p-5 border border-gray-200 shadow-sm min-w-0">
    <div class="flex flex-row mb-3 sm:mb-4 justify-between items-center gap-2">
        <div class="{{ $iconBg }} rounded-xl w-10 h-10 sm:w-11 sm:h-11 text-white flex items-center justify-center flex-shrink-0">
            @if(str_contains($icon, '<svg') || str_contains($icon, '<path'))
                {!! $icon !!}
            @else
                <i class="{{ $icon }} text-lg" aria-hidden="true"></i>
            @endif
        </div>
        @if($badgeText)
            <div class="flex flex-row gap-x-1 font-bold items-center text-[11px] sm:text-xs px-2.5 py-1 rounded-full {{ $badgeClass }}">
                {{ $badgeText }}
            </div>
        @endif
    </div>
    <h3 class="text-lg sm:text-2xl font-display text-[#111827] font-bold mb-1 break-words leading-tight">
        {{ $value }}
    </h3>
    <p class="text-xs sm:text-sm text-[#4B5563] font-semibold mb-0">
        {{ $title }}
    </p>
    @if($subtitle)
        <span class="text-xs text-[#4B5563] mt-1 block">{{ $subtitle }}</span>
    @endif
</div>
