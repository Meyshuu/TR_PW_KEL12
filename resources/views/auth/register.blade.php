@extends('layouts.app')

@section('title', 'Daftar | Manik Manik')
@section('meta-description', 'Buat akun pelanggan Manik Manik.')

@section('content')
    <section class="mx-auto max-w-xl px-5 py-10 sm:px-8 sm:py-14" aria-labelledby="register-title">
        <h1 class="text-3xl font-semibold tracking-tight text-ink" id="register-title">Buat akun pelanggan</h1>
        <p class="mt-3 text-sm leading-6 text-muted">Daftar untuk melihat pesanan Anda kembali kapan saja.</p>

        <form class="mt-8 space-y-5 rounded-2xl border border-line bg-paper p-5 sm:p-6" method="POST" action="{{ route('register') }}">
            @csrf
            <div>
                <label class="mb-2 block text-sm font-medium text-ink" for="name">Nama</label>
                <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="name" name="name" type="text" autocomplete="name" value="{{ old('name') }}" maxlength="255" required>
                @error('name')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-ink" for="email">Email</label>
                <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" maxlength="255" required>
                @error('email')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-ink" for="password">Kata sandi</label>
                <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                @error('password')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-ink" for="password_confirmation">Ulangi kata sandi</label>
                <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </div>
            <button class="inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white transition-colors duration-200 hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="submit">Daftar</button>
        </form>
    </section>
@endsection
