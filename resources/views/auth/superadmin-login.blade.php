@extends('layouts.auth')

@section('title', 'Masuk Super Admin')
@section('side_title', 'Area Super Admin')
@section('side_text', 'Kelola mitra rental dan pantau seluruh unit dari satu tempat.')

{{-- Halaman ini tidak untuk umum: jangan diindeks mesin pencari. --}}
@section('head')
    <meta name="robots" content="noindex, nofollow">
@endsection

@section('content')
    <h2>Masuk Super Admin</h2>
    <p class="lead">Halaman khusus Super Admin. Masukkan email dan kata sandi.</p>

    <form method="POST" action="{{ route('superadmin.login.attempt') }}" novalidate>
        @csrf

        @error('email')
            <div class="alert alert-error" role="alert">{{ $message }}</div>
        @enderror

        <div class="field @error('email') has-error @enderror">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   autocomplete="email" placeholder="nama@email.com" required autofocus>
        </div>

        <div class="field @error('password') has-error @enderror">
            <label for="password">Kata sandi</label>
            <div class="control">
                <input id="password" type="password" name="password"
                       autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                <button type="button" class="toggle" data-toggle-password="password" aria-pressed="false">Lihat</button>
            </div>
            @error('password') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="row">
            <label class="check">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Ingat saya
            </label>
        </div>

        <button type="submit" class="btn">Masuk</button>
    </form>
@endsection
