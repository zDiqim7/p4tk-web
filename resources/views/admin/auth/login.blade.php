@extends('admin.layout')

@section('title', 'Masuk Petugas')
@section('body-class', 'admin-page admin-login-page')

@section('content')
    <main class="auth-layout">
        <a class="auth-brand" href="{{ route('home') }}" aria-label="Kembali ke beranda">
            <span class="auth-brand-mark" aria-hidden="true">AP</span>
            <span class="auth-brand-copy">
                <strong>Panel Petugas</strong>
                <small>Pengelolaan Operasional Bisnis</small>
            </span>
        </a>

        <section class="auth-card" aria-labelledby="login-title">
            <div class="auth-card-heading">
                <span class="auth-eyebrow">AKSES PETUGAS</span>
                <h1 id="login-title">Masuk</h1>
                <p>Masuk untuk mengelola pesanan, katalog, dan pengaturan bisnis.</p>
            </div>

            @if ($errors->any())
                <div class="auth-error-banner" role="alert" aria-labelledby="login-error-title">
                    <strong id="login-error-title">Gagal masuk</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="auth-form" method="POST" action="{{ route('admin.login.store') }}">
                @csrf
                <div class="auth-field">
                    <label for="email">Email <span aria-hidden="true">*</span></label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        placeholder="nama@email.com"
                        required
                        autocomplete="username"
                        autofocus
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <p id="email-error" class="auth-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="password">Password <span aria-hidden="true">*</span></label>
                    <div class="auth-password-control">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            placeholder="Kata sandi"
                            required
                            autocomplete="current-password"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        >
                        <button
                            class="auth-password-toggle"
                            type="button"
                            data-password-toggle
                            aria-controls="password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                        >Tampilkan</button>
                    </div>
                    @error('password')
                        <p id="password-error" class="auth-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <label class="auth-remember" for="remember">
                    <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                    <span>Ingat Saya</span>
                </label>

                <button class="auth-submit" type="submit">
                    Masuk
                    <span aria-hidden="true">→</span>
                </button>
            </form>

            <script>
                const passwordInput = document.getElementById('password');
                const passwordToggle = document.querySelector('[data-password-toggle]');

                passwordToggle.addEventListener('click', () => {
                    const isVisible = passwordInput.type === 'password';
                    passwordInput.type = isVisible ? 'text' : 'password';
                    passwordToggle.setAttribute('aria-pressed', String(isVisible));
                    passwordToggle.setAttribute('aria-label', `${isVisible ? 'Sembunyikan' : 'Tampilkan'} kata sandi`);
                    passwordToggle.textContent = isVisible ? 'Sembunyikan' : 'Tampilkan';
                });
            </script>

            <a class="auth-home-link" href="{{ route('home') }}">
                <span aria-hidden="true">←</span>
                Kembali ke Kopisthetics
            </a>
        </section>

        <span class="auth-decoration auth-decoration-one" aria-hidden="true"></span>
        <span class="auth-decoration auth-decoration-two" aria-hidden="true"></span>
    </main>
@endsection
