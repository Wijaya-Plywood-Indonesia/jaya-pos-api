@extends('layouts.public')

@section('title', 'Verifikasi email · Mawra POS')

@section('head')
    @include('auth._styles')
@endsection

@section('content')
    <div class="wrap">
        <div class="card">
            <h1>Verifikasi email</h1>
            <p class="sub">Kami mengirim kode 6 angka ke <b>{{ $email }}</b>. Masukkan kodenya di sini untuk mulai memakai cafe-mu.</p>

            @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif

            <form method="POST" action="{{ route('verifikasi') }}" novalidate>
                @csrf
                <label class="l" for="code">Kode verifikasi</label>
                <input class="code" type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus required>
                <div class="hint">Berlaku 15 menit. Salah 5 kali, kodenya hangus dan perlu diminta ulang.</div>
                @error('code')<div class="err">{{ $message }}</div>@enderror

                <button class="btn primary submit" type="submit">Verifikasi</button>
            </form>

            <div class="row">
                Belum menerima kode?
                <form method="POST" action="{{ route('verifikasi.kirim-ulang') }}" style="display:inline">
                    @csrf
                    <button class="linkbtn" type="submit">Kirim ulang kode</button>
                </form>
            </div>
            <div class="row">
                <form method="POST" action="{{ route('verifikasi.keluar') }}" style="display:inline">
                    @csrf
                    <button class="linkbtn" type="submit">Keluar</button>
                </form>
            </div>
        </div>
    </div>
@endsection
