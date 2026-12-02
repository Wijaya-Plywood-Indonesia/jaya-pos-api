@extends('layouts.public')

@section('title', 'Password baru · Mawra POS')

@section('head')
    @include('auth._styles')
@endsection

@section('content')
    <div class="wrap">
        <div class="card">
            <h1>Buat password baru</h1>
            <p class="sub">Masukkan kode 6 angka dari email, lalu password barumu.</p>

            @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif

            <form method="POST" action="/reset-password" novalidate>
                @csrf
                <label class="l" for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                @error('email')<div class="err">{{ $message }}</div>@enderror

                <label class="l" for="code">Kode dari email</label>
                <input class="code" type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                <div class="hint">Berlaku 15 menit. Salah 5 kali, kodenya hangus dan perlu diminta ulang.</div>
                @error('code')<div class="err">{{ $message }}</div>@enderror

                <label class="l" for="password">Password baru</label>
                <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
                <div class="hint">Minimal 8 karakter.</div>
                @error('password')<div class="err">{{ $message }}</div>@enderror

                <label class="l" for="password_confirmation">Ulangi password baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>

                <button class="btn primary submit" type="submit">Simpan password</button>
            </form>

            <div class="row">
                Kode belum masuk? <a href="/lupa-password">Minta kode lagi</a>
            </div>
        </div>
    </div>
@endsection
