@extends('layouts.app')

@section('title', 'Tambah Produk | Manik Manik')
@section('meta-description', 'Tambahkan produk ke katalog Manik Manik.')

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14" aria-labelledby="product-title">
        <a class="text-sm font-medium text-earth-dark underline underline-offset-4" href="{{ route('admin.products.index') }}">Kembali ke produk</a>
        <h1 class="mt-4 text-3xl font-semibold tracking-tight text-ink" id="product-title">Tambah produk</h1>
        @include('admin.products._form')
    </section>
@endsection
