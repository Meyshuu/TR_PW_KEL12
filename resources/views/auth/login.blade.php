@extends('layouts.app')

@section('title', 'Masuk | Manik Manik')
@section('meta-description', 'Masuk ke akun pelanggan Manik Manik.')

@section('content')
    <section class="mx-auto max-w-xl px-5 py-10 sm:px-8 sm:py-14" aria-labelledby="login-title">
        <h1 class="text-3xl font-semibold tracking-tight text-ink" id="login-title">Masuk ke akun</h1>
        <p class="mt-3 text-sm leading-6 text-muted">Masuk untuk melihat pesanan yang terhubung ke akun Anda.</p>

        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-rose bg-rose-soft px-4 py-3 text-sm text-earth-dark" role="alert">
                <p class="font-semibold">Belum dapat masuk.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="mt-8 space-y-5 rounded-2xl border border-line bg-paper p-5 sm:p-6" method="POST" action="{{ route('login') }}">
            @csrf
            <div>
                <label class="mb-2 block text-sm font-medium text-ink" for="email">Email</label>
                <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" maxlength="255" required>
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-ink" for="password">Kata sandi</label>
                <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white transition-colors duration-200 hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="submit">Masuk</button>
        </form>
    </section>
@endsection
