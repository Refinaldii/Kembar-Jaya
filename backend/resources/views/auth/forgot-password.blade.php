@extends('layouts.app')

@section('title', 'Lupa Password - Kembar Jaya Farm')

@section('content')
<div class="auth-wrap">
    <div class="auth-box">
        <div class="auth-logo">🔑</div>
        <h2 class="auth-title">Lupa Password?</h2>
        <p class="auth-sub">
            Masukkan email Anda dan kami akan mengirimkan link untuk mereset password.
        </p>

        @if (session('status'))
            <div class="alert alert-success" style="margin-bottom:16px;">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom:16px;">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="auth-form">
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

            <button type="submit" class="btn-auth btn-full">
                Kirim Link Reset Password
            </button>
        </form>

        <div class="auth-footer-link">
            Ingat password?
            <a href="{{ route('login') }}" class="auth-link">Kembali ke Login</a>
        </div>
    </div>
</div>
@endsection
