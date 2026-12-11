@extends('layouts.app')

@section('title', 'Konfirmasi Password - Kembar Jaya Farm')

@section('content')
<div class="auth-wrap">
    <div class="auth-box">
        <div class="auth-logo">🛡️</div>
        <h2 class="auth-title">Konfirmasi Password</h2>
        <p class="auth-sub">
            Ini adalah area aman. Konfirmasi password Anda sebelum melanjutkan.
        </p>

        @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom:16px;">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.confirm') }}" class="auth-form">
            @csrf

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

            <button type="submit" class="btn-auth btn-full">
                Konfirmasi
            </button>
        </form>
    </div>
</div>
@endsection
