@props([
    'title' => null,
    'subtitle' => null,
    'headerAction' => null,
    'class' => ''
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-200 ' . $class]) }}>
    @if($title || $headerAction)
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 sm:pb-4 mb-4 border-b border-gray-200 gap-3">
            <div class="min-w-0">
                @if($title)
                    <h2 class="text-base sm:text-lg font-display font-bold text-[#111827] mb-0.5">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <p class="text-xs sm:text-sm text-[#4B5563] mb-0">{{ $subtitle }}</p>
                @endif
            </div>
            @if($headerAction)
                <div class="w-full sm:w-auto flex-shrink-0">
                    {{ $headerAction }}
                </div>
            @endif
        </div>
    @endif

    <div class="w-full min-w-0">
        {{ $slot }}
    </div>
</div>
