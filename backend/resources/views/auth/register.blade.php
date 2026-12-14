@extends('layouts.app')

@section('title', 'Daftar Akun - Kembar Jaya Farm')

@section('content')
<div class="auth-wrap">
    <div class="auth-box">
        <div class="auth-logo">🌿</div>
        <h2 class="auth-title">Buat Akun Baru</h2>
        <p class="auth-sub">Bergabung bersama Kembar Jaya Farm</p>

        {{-- Validasi error --}}
        @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom:16px;">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="auth-form">
            @csrf

            <div class="form-group">
                <label class="form-label" for="name">Nama Lengkap</label>
                <input
                    id="name"
                    class="form-input {{ $errors->has('name') ? 'is-invalid' : '' }}"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Nama lengkap Anda"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input
                    id="email"
                    class="form-input {{ $errors->has('email') ? 'is-invalid' : '' }}"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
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
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Konfirmasi Password</label>
                <input
                    id="password_confirmation"
                    class="form-input"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi password"
                >
            </div>

            <button type="submit" class="btn-auth btn-full">
                Daftar Sekarang
            </button>
        </form>

        <div class="auth-footer-link">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="auth-link">Login di sini</a>
        </div>
    </div>
</div>
@endsection
