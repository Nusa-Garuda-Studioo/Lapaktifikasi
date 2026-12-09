<aside class="left-sidebar" aria-label="Navigasi samping desktop">
    @auth
        @if(Auth::user()->role_id == \App\Enums\Role::ADMIN->value)
            @include('partials.layout.sidebar_admin')
        @elseif(Auth::user()->role_id == \App\Enums\Role::SELLER->value)
            @include('partials.layout.sidebar_seller')
        @else
            @include('partials.layout.sidebar_customer')
        @endif
    @else
        @include('partials.layout.sidebar_customer')
    @endauth
</aside>
