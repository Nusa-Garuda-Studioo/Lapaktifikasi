@extends('layout')

@section('title', 'Halaman Tidak Ditemukan - 404')

@section('content')
<div class="min-h-[60vh] flex items-center justify-center py-8 px-2">
    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 max-w-lg w-full text-center shadow-sm">
        <div class="font-display text-6xl sm:text-7xl font-extrabold text-[#111827] leading-none mb-3">404</div>
        <h1 class="text-xl sm:text-2xl font-bold text-[#111827] mb-2">Halaman Tidak Ditemukan</h1>
        <p class="text-sm sm:text-base text-[#4B5563] leading-relaxed mb-6">
            Maaf, halaman atau produk yang Anda cari mungkin sudah tidak aktif, dihapus oleh seller, atau alamat URL tidak sesuai.
        </p>
        <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="{{ route('premium.katalog') }}" class="w-full sm:w-auto min-h-[46px] px-6 py-2.5 rounded-xl bg-[#5417D7] hover:bg-[#4312AD] text-white font-bold text-sm inline-flex items-center justify-center gap-2 no-underline">
                <i class="bi bi-grid" aria-hidden="true"></i> Kembali ke Katalog
            </a>
            <a href="{{ url('/') }}" class="w-full sm:w-auto min-h-[46px] px-6 py-2.5 rounded-xl bg-white border border-gray-300 text-[#111827] hover:bg-gray-50 font-bold text-sm inline-flex items-center justify-center gap-2 no-underline">
                <i class="bi bi-house" aria-hidden="true"></i> Beranda
            </a>
        </div>
    </div>
</div>
@endsection
