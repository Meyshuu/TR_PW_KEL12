<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="@yield('meta-description', 'Aksesori manik-manik buatan tangan, dirangkai dengan penuh perhatian.')">
        <title>@yield('title', 'Manik Manik — Aksesori buatan tangan')</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-cream font-sans text-ink antialiased">
        <a class="skip-link cursor-pointer" href="#main-content">Lewati ke konten utama</a>

        <header class="border-b border-line bg-cream">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-12">
                <a class="inline-flex min-h-11 cursor-pointer items-center gap-3 rounded-sm text-lg font-semibold tracking-tight text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('products.index') }}" aria-label="Manik Manik — Beranda">
                    <svg aria-hidden="true" class="size-8 text-earth-dark" viewBox="0 0 32 32" fill="none">
                        <circle cx="16" cy="16" r="11.5" stroke="currentColor" stroke-width="1.5" />
                        <circle cx="16" cy="4.5" r="2.5" fill="var(--color-clay)" />
                        <circle cx="27.5" cy="16" r="2.5" fill="var(--color-earth)" />
                        <circle cx="16" cy="27.5" r="2.5" fill="var(--color-rose)" />
                        <circle cx="4.5" cy="16" r="2.5" fill="var(--color-earth-dark)" />
                    </svg>
                    <span>Manik Manik</span>
                </a>

                <nav class="flex flex-wrap items-center justify-end gap-1" aria-label="Navigasi utama">
                    <a class="inline-flex min-h-11 cursor-pointer items-center rounded-sm px-3 text-sm font-medium text-ink transition-colors duration-200 hover:text-earth-dark focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('products.index') }}#collection">
                        Koleksi
                    </a>
                    <a class="inline-flex min-h-11 cursor-pointer items-center rounded-sm px-3 text-sm font-medium text-ink transition-colors duration-200 hover:text-earth-dark focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('products.preorders') }}">
                        Pre-order
                    </a>
                    @auth
                        <a class="inline-flex min-h-11 cursor-pointer items-center rounded-sm px-3 text-sm font-medium text-ink transition-colors duration-200 hover:text-earth-dark focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('account.orders.index') }}">Pesanan saya</a>
                        @if (auth()->user()->role === 'admin')
                            <a class="inline-flex min-h-11 cursor-pointer items-center rounded-sm px-3 text-sm font-medium text-ink transition-colors duration-200 hover:text-earth-dark focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('admin.dashboard') }}">Panel admin</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="inline-flex min-h-11 cursor-pointer items-center rounded-sm px-3 text-sm font-medium text-earth-dark underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="submit">Keluar</button>
                        </form>
                    @else
                        <a class="inline-flex min-h-11 cursor-pointer items-center rounded-sm px-3 text-sm font-medium text-ink transition-colors duration-200 hover:text-earth-dark focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('register') }}">Daftar</a>
                        <a class="inline-flex min-h-11 cursor-pointer items-center rounded-sm px-3 text-sm font-medium text-ink transition-colors duration-200 hover:text-earth-dark focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('login') }}">Masuk</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="flex-1" id="main-content">
            @yield('content')
        </main>

        <footer class="border-t border-line">
            <div class="mx-auto max-w-7xl px-5 py-8 text-sm text-muted sm:px-8 lg:px-12">
                <p>Dirangkai dengan tangan, satu demi satu.</p>
            </div>
        </footer>
    </body>
</html>
