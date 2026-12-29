@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <section class="account-panel">
        <p class="eyebrow">Selamat datang kembali</p>
        <h1>Masuk ke FlipPlay.</h1>
        @if ($errors->any())
            <div class="form-errors" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('account.login.store') }}" class="stack-form">
            @csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
            <button class="button button-dark" type="submit">Masuk</button>
        </form>
        <p class="form-footnote">Belum punya akun? <a href="{{ route('account.register') }}">Daftar di sini</a>.</p>
    </section>
@endsection
