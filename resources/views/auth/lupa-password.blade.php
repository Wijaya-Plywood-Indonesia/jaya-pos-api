@extends('layouts.public')

@section('title', 'Lupa password · Mawra POS')

@section('head')
    @include('auth._styles')
@endsection

@section('content')
    <div class="wrap">
        <div class="card">
            <h1>Lupa password</h1>
            <p class="sub">Masukkan email akunmu. Kami kirim kode 6 angka untuk membuat password baru.</p>

            <form method="POST" action="/lupa-password" novalidate>
                @csrf
                <label class="l" for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" autofocus required>
                @error('email')<div class="err">{{ $message }}</div>@enderror

                <button class="btn primary submit" type="submit">Kirim kode</button>
            </form>

            <div class="row"><a href="/admin/login">Kembali ke halaman masuk</a></div>
        </div>
    </div>
@endsection
