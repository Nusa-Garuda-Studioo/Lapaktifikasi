@php
    $needsDataTables = View::hasSection('use_datatables')
        || request()->is('mitra_industri*', 'testimoni*', 'premium/inventaris*', 'admin/*');
@endphp

<!-- Modal Logout -->
<div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border border-gray-200 rounded-2xl shadow-xl overflow-hidden">
            <div class="modal-header border-b border-gray-200 bg-gray-50 px-5 py-4">
                <h5 class="modal-title font-display font-bold text-[#111827] text-base" id="exampleModalLabel">Konfirmasi Logout</h5>
                <button type="button" class="close min-w-[44px] min-h-[44px] flex items-center justify-center text-[#4B5563]" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-5 text-[#4B5563] text-sm">
                Apakah Anda yakin ingin keluar dari akun Anda?
            </div>
            <div class="modal-footer border-t border-gray-200 bg-gray-50 px-5 py-3 flex gap-2">
                <button type="button" class="min-h-[44px] px-5 py-2 rounded-xl border border-gray-300 bg-white text-[#111827] text-sm font-semibold hover:bg-gray-100 cursor-pointer" data-dismiss="modal">Batal</button>
                <form method="POST" action="{{ route('logout') }}" id="lp-logout-form" class="m-0">
                    @csrf
                    <button type="submit" class="min-h-[44px] px-5 py-2 rounded-xl bg-[#B91C1C] hover:bg-red-800 text-white text-sm font-bold border-0 cursor-pointer inline-flex items-center justify-center transition-colors">Logout</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Core JS (Single Bootstrap 4.6 bundle includes Popper; Moment.js removed as unused) -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

<!-- Conditional DataTables JS (Only loaded where DataTables is initialized) -->
@if($needsDataTables)
    <script src="{{ asset('assets/datatables/media/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/datatables.net-select-bs4/js/select.bootstrap4.min.js') }}"></script>
@endif

<!-- App Shell Vanilla JS (Drawer, Mobile Search, Escape handler) -->
<script src="{{ asset('js/app-shell.js') }}?v={{ file_exists(public_path('js/app-shell.js')) ? filemtime(public_path('js/app-shell.js')) : 1 }}" defer></script>
<!-- Global Anti-Double-Click Guard & Smart Live Polling Engine -->
<script src="{{ asset('js/lp-guard.js') }}?v={{ file_exists(public_path('js/lp-guard.js')) ? filemtime(public_path('js/lp-guard.js')) : 1 }}"></script>
<script src="{{ asset('js/lp-live.js') }}?v={{ file_exists(public_path('js/lp-live.js')) ? filemtime(public_path('js/lp-live.js')) : 1 }}"></script>

<script>
    if (window.jQuery) {
        jQuery(function ($) {
            $('.modal').appendTo('body');
        });
    }
</script>

@stack('scripts')

<!-- PWA Service Worker & Install Prompt -->
@include('partials.pwa_install_prompt')
