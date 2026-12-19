<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Kembar Jaya Farm')</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
    @php
        $cartCount = auth()->check() ? collect(session(\App\Http\Controllers\CartController::sessionKey(), []))->sum('quantity') : 0;
    @endphp

    <!-- Navigation (Frontend) -->
    <nav class="nav" id="frontend-nav">
        <div class="nav-inner" style="display: flex; align-items: center; justify-content: space-between;">
            <!-- Kiri: Menu Navigasi -->
            <ul class="nav-links">
                <li class="{{ request()->routeIs('home') ? 'active' : '' }}"><a href="{{ route('home') }}">Beranda</a></li>
                <li class="{{ request()->routeIs('products.*') ? 'active' : '' }}"><a href="{{ route('products.index') }}">Produk</a></li>
                <li class="{{ request()->routeIs('articles.*') ? 'active' : '' }}"><a href="{{ route('articles.index') }}">Berita &amp; Edukasi</a></li>
                <li class="{{ request()->routeIs('cart.*') || request()->routeIs('checkout.*') ? 'active' : '' }}">
                    <a href="{{ route('cart.index') }}">Keranjang <span class="badge-count">{{ $cartCount }}</span></a>
                </li>
                @auth
                    <li class="{{ request()->routeIs('orders.*') ? 'active' : '' }}"><a href="{{ route('orders.index') }}">Pesanan</a></li>
                    @if(auth()->user()->role === 'admin')
                        <li style="background: var(--primary-dark); color:#fff;"><a href="/admin">Ke Admin</a></li>
                    @endif
                    <li>
                        <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                            @csrf
                            <button type="submit">Logout</button>
                        </form>
                    </li>
                @else
                    <li class="{{ request()->routeIs('login') ? 'active' : '' }}"><a href="{{ route('login') }}">Login</a></li>
                    <li class="{{ request()->routeIs('register') ? 'active' : '' }}"><a href="{{ route('register') }}">Daftar</a></li>
                @endauth
            </ul>

            <!-- Kanan: Logo Kembar Jaya Farm -->
            <a href="{{ route('home') }}" class="logo" style="display: flex; align-items: center; gap: 8px;">
                <img src="{{ asset('images/Logo.png') }}" alt="Kembar Jaya Farm" style="height: 36px; width: auto;">
                <span>KEMBAR JAYA FARM</span>
            </a>
        </div>
    </nav>

    <div class="container">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-error">
                <ul style="margin-left: 18px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-inner">
            <div class="footer-section">
                <h4>Kembar Jaya Farm</h4>
                <p>Menyediakan produk pertanian berkualitas dan artikel edukasi pertanian terpercaya untuk masyarakat Indonesia.</p>
            </div>
            <div class="footer-section">
                <h4>Link Cepat</h4>
                <ul>
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('products.index') }}">Katalog Produk</a></li>
                    <li><a href="{{ route('articles.index') }}">Berita &amp; Edukasi</a></li>
                    <li><a href="{{ route('cart.index') }}">Keranjang Belanja</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Kontak</h4>
                <p>Email: kembarjayafarmsrg@gmail.com<br>Telp: +62 822-6460-8412<br>Alamat: Gg. 2, Kebayan 5, Sragen Kulon, Kec. Sragen, Kabupaten Sragen, Jawa Tengah</p>
            </div>
            <div class="footer-section">
                <h4>Jam Operasional</h4>
                <p>Senin - Sabtu: 08.00 - 17.00 WIB<br>Instagram: @kembarjayafarm.srg<br>Facebook: Kembar Jaya Farm</p>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; {{ date('Y') }} Kembar Jaya Farm. Hak Cipta Dilindungi.
        </div>
    </footer>
</body>
</html>