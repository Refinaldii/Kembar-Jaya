@extends('layouts.app')

@section('title', 'Login - Kembar Jaya Farm')

@section('content')
<div class="auth-wrap">
    <div class="auth-box">
        <div class="auth-logo">🌿</div>
        <h2 class="auth-title">Masuk ke Akun</h2>
        <p class="auth-sub">Selamat datang kembali di Kembar Jaya Farm</p>

        {{-- Status reset password --}}
        @if (session('status'))
            <div class="alert alert-success" style="margin-bottom:16px;">
                {{ session('status') }}
            </div>
        @endif

        {{-- Validasi error --}}
        @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom:16px;">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="auth-form">
            @csrf

            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input
                    id="email"
                    class="form-input {{ $errors->has('email') ? 'is-invalid' : '' }}"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    autocapitalize="none"
                    autocorrect="off"
                    spellcheck="false"
                    placeholder="contoh@email.com"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input
                    id="password"
                    class="form-input {{ $errors->has('password') ? 'is-invalid' : '' }}"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                >
            </div>

            <div class="auth-remember">
                <label class="remember-label">
                    <input type="checkbox" name="remember" id="remember_me">
                    <span>Ingat saya</span>
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="auth-link-muted">Lupa password?</a>
                @endif
            </div>

            <button type="submit" class="btn-auth btn-full">
                Masuk
            </button>
        </form>

        <div class="auth-footer-link">
            Belum punya akun?
            <a href="{{ route('register') }}" class="auth-link">Daftar di sini</a>
        </div>
    </div>
</div>
@endsection
