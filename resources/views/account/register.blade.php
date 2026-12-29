@extends('layouts.app')

@section('title', 'Buat akun')

@section('content')
    <section class="account-panel">
        <p class="eyebrow">Mulai menyusun rak ceritamu</p>
        <h1>Buat akun FlipPlay.</h1>
        @if ($errors->any())
            <div class="form-errors" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('account.register.store') }}" class="stack-form">
            @csrf
            <label>Nama<input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
            <label>Ulangi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
            <button class="button button-dark" type="submit">Buat akun</button>
        </form>
        <p class="form-footnote">Sudah terdaftar? <a href="{{ route('account.login') }}">Masuk</a>.</p>
    </section>
@endsection
