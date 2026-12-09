@extends('layout')

@section('title', 'Lihat Screenshots Produk')

@section('content')

<div>
    @include('partials.breadcrumb', ['items' => [
        'Beranda' => url('/'),
        'Menu Produk' => url('/menu_produk'),
        'Screenshots Produk' => null
    ]])

    <div class="dash-card">
        <div class="pb-3 mb-3 border-bottom">
            <h1 class="h5 text-dark font-weight-bold mb-0">
                <i class="bi bi-images mr-2" style="color: #5417d7;" aria-hidden="true"></i> Screenshots Produk
            </h1>
        </div>

        <div id="carouselExampleIndicators3" class="carousel slide mb-4" data-ride="carousel">
            <ol class="carousel-indicators">
                @foreach($getFiles as $index => $img)
                    <li data-target="#carouselExampleIndicators3" data-slide-to="{{ $index }}" class="{{ $index == 0 ? 'active' : '' }}"></li>
                @endforeach
            </ol>
            <div class="carousel-inner rounded" style="background: #111827;">
                @foreach($getFiles as $index => $img)
                <div class="carousel-item {{ $index == 0 ? 'active' : '' }}">
                    <img src="{{ asset('assets/' . $folderExtract . '/' . $img) }}"
                        class="d-block w-100 mx-auto" style="max-height: 60vh; object-fit: contain;" alt="Screenshot produk {{ $index + 1 }}" loading="lazy">
                </div>
                @endforeach
            </div>
            @if(count($getFiles) > 1)
            <a class="carousel-control-prev" href="#carouselExampleIndicators3" role="button" data-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="sr-only">Sebelumnya</span>
            </a>
            <a class="carousel-control-next" href="#carouselExampleIndicators3" role="button" data-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="sr-only">Berikutnya</span>
            </a>
            @endif
        </div>

        <div class="pt-3 border-top">
            <a href="{{ url()->previous() && url()->previous() !== url()->current() ? url()->previous() : url('/menu_produk') }}" class="btn btn-outline-secondary font-weight-bold px-4" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
            </a>
        </div>
    </div>
</div>

@endsection
