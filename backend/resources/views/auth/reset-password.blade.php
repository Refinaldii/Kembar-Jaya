@extends('layouts.app')

@section('title', 'Reset Password - Kembar Jaya Farm')

@section('content')
<div class="auth-wrap">
    <div class="auth-box">
        <div class="auth-logo">🔒</div>
        <h2 class="auth-title">Buat Password Baru</h2>
        <p class="auth-sub">Masukkan password baru untuk akun Anda.</p>

        @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom:16px;">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.store') }}" class="auth-form">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input
                    id="email"
                    class="form-input {{ $errors->has('email') ? 'is-invalid' : '' }}"
                    type="email"
                    name="email"
                    value="{{ old('email', $request->email) }}"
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
                <label class="form-label" for="password">Password Baru</label>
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
                <label class="form-label" for="password_confirmation">Konfirmasi Password Baru</label>
                <input
                    id="password_confirmation"
                    class="form-input"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi password baru"
                >
            </div>

            <button type="submit" class="btn-auth btn-full">
                Simpan Password Baru
            </button>
        </form>
    </div>
</div>
@endsection
