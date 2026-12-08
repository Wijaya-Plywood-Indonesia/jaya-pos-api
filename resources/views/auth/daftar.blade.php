@extends('layouts.public')

@section('title', 'Daftar gratis · Mawra POS')

@section('head')
    <style>
        .wrap { max-width: 520px; margin: 18px auto 0; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 20px; padding: 26px; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        .sub { color: var(--muted); margin: 0 0 20px; font-size: 14px; }
        label.l { display: block; font-weight: 700; font-size: 13px; margin: 14px 0 6px; }
        input[type=text], input[type=email], input[type=password], input[inputmode=numeric] {
            width: 100%; padding: 12px 14px; border-radius: 11px; border: 1.5px solid var(--line);
            background: var(--field); color: var(--text); font-size: 15px; font-family: inherit;
        }
        input:focus { outline: none; border-color: var(--red); }
        .hint { color: var(--muted); font-size: 12.5px; margin-top: 5px; }
        .err { color: #dc2626; font-size: 13px; margin-top: 5px; font-weight: 600; }
        .tpl { display: grid; gap: 10px; }
        .tpl label { display: flex; gap: 12px; align-items: flex-start; border: 1.5px solid var(--line); border-radius: 13px; padding: 13px; cursor: pointer; background: var(--field); }
        .tpl label:has(input:checked) { border-color: var(--red); background: rgba(215,38,61,.07); }
        .tpl input { margin-top: 4px; accent-color: var(--red); }
        .tpl b { display: block; font-size: 14.5px; }
        .tpl span { color: var(--muted); font-size: 13px; }
        .terms { display: flex; gap: 10px; align-items: flex-start; margin-top: 18px; font-size: 13.5px; }
        .terms input { margin-top: 3px; accent-color: var(--red); }
        .submit { width: 100%; margin-top: 22px; }
        .hp { position: absolute; left: -9999px; height: 0; overflow: hidden; }
        .live { font-size: 12.5px; margin-top: 5px; font-weight: 600; }
        .live.bad { color: #dc2626; }
        .live.ok { color: #15803d; }
        input.bad { border-color: #dc2626; }
        .note { background: #fffbeb; border: 1px solid #fde68a; color: #78350f; border-radius: 11px; padding: 10px 14px; font-size: 13px; margin: 0 0 6px; }
        .login { text-align: center; margin-top: 16px; font-size: 14px; color: var(--muted); }
    </style>
    @include('auth._reveal')
@endsection

@section('content')
    <div class="wrap">
        <div class="card">
            <h1>Daftar gratis</h1>
            <p class="sub">Buat cafe dan akun owner-mu. Sekitar 2 menit, gratis tanpa biaya pendaftaran.</p>

            <form method="POST" action="/daftar" id="form-daftar" novalidate>
                @csrf

                @if ($errors->any())
                    <div class="note">Ada isian yang perlu diperbaiki. Demi keamanan, password dan PIN perlu diketik ulang, sedangkan isian lainnya sudah tersimpan.</div>
                @endif

                {{-- Jebakan bot, jangan diisi --}}
                <div class="hp" aria-hidden="true">
                    <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                <label class="l" for="cafe_name">Nama cafe</label>
                <input type="text" id="cafe_name" name="cafe_name" value="{{ old('cafe_name') }}" placeholder="Contoh: Kopi Senja" maxlength="60" required>
                @error('cafe_name')<div class="err">{{ $message }}</div>@enderror

                <label class="l" for="name">Nama kamu (pemilik)</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Nama lengkap" maxlength="80" required>
                @error('name')<div class="err">{{ $message }}</div>@enderror

                <label class="l" for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required>
                <div class="live" id="em-live"></div>
                @if (config('jaya.email_codes'))
                    <div class="hint">Kami kirim kode verifikasi 6 angka ke email ini. Pastikan benar, dan dipakai juga untuk lupa password.</div>
                @endif
                @error('email')<div class="err">{{ $message }}</div>@enderror

                <label class="l" for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
                <div class="hint">Minimal 8 karakter. Dipakai untuk masuk ke panel web.</div>
                <div class="live" id="pw-live"></div>
                @error('password')<div class="err">{{ $message }}</div>@enderror

                <label class="l" for="password_confirmation">Ulangi password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                <div class="live" id="pc-live"></div>

                <label class="l" for="pin">PIN owner (4 angka)</label>
                <input type="password" id="pin" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" required>
                <div class="hint">Dipakai untuk masuk di aplikasi kasir dan menyetujui diskon manual. Jangan sama dengan PIN kasir.</div>
                <div class="live" id="pin-live"></div>
                @error('pin')<div class="err">{{ $message }}</div>@enderror

                <label class="l">Jenis usaha</label>
                <div class="tpl">
                    @foreach ($templates as $key => $tpl)
                        <label>
                            <input type="radio" name="template" value="{{ $key }}" @checked(old('template', 'kafe-kopi') === $key)>
                            <div><b>{{ $tpl['name'] }}</b><span>{{ $tpl['description'] }}</span></div>
                        </label>
                    @endforeach
                </div>
                @error('template')<div class="err">{{ $message }}</div>@enderror

                <label class="terms">
                    <input type="checkbox" name="terms" value="1" @checked(old('terms'))>
                    <span>Saya setuju dengan <a href="/syarat" target="_blank">Syarat layanan</a> dan <a href="/privasi" target="_blank">Kebijakan privasi</a>.</span>
                </label>
                @error('terms')<div class="err">{{ $message }}</div>@enderror

                <button class="btn primary submit" type="submit">Buat cafe saya</button>
            </form>
        </div>

        <p class="login">Sudah punya akun? <a href="/admin">Masuk</a></p>
    </div>

    <script>
        (function () {
            var form = document.getElementById('form-daftar');
            if (!form) return;
            var el = function (id) { return document.getElementById(id); };
            var f = { email: el('email'), pw: el('password'), pc: el('password_confirmation'), pin: el('pin') };
            var live = { email: el('em-live'), pw: el('pw-live'), pc: el('pc-live'), pin: el('pin-live') };
            var touched = {};

            // PIN hanya angka
            f.pin.addEventListener('input', function () { f.pin.value = f.pin.value.replace(/[^0-9]/g, '').slice(0, 4); });

            function show(key, ok, msg) {
                live[key].textContent = msg || '';
                live[key].className = 'live ' + (msg ? (ok ? 'ok' : 'bad') : '');
                f[key].classList.toggle('bad', !!msg && !ok);
            }

            var checks = {
                email: function () {
                    var v = f.email.value.trim();
                    if (!v) return [false, 'Email wajib diisi.'];
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return [false, 'Format email belum benar, contoh: nama@email.com.'];
                    return [true, ''];
                },
                pw: function () {
                    var n = f.pw.value.length;
                    if (n === 0) return [false, 'Password wajib diisi.'];
                    if (n < 8) return [false, 'Password terlalu pendek: ' + n + ' dari minimal 8 karakter.'];
                    return [true, 'Password cukup panjang.'];
                },
                pc: function () {
                    if (!f.pc.value) return [false, 'Ulangi password di sini.'];
                    if (f.pc.value !== f.pw.value) return [false, 'Password belum sama dengan yang di atas.'];
                    return [true, 'Password sama.'];
                },
                pin: function () {
                    var n = f.pin.value.length;
                    if (n === 0) return [false, 'PIN wajib diisi.'];
                    if (n < 4) return [false, 'PIN harus 4 angka (baru ' + n + ').'];
                    return [true, 'PIN sudah 4 angka.'];
                }
            };

            function run(key, force) {
                if (!force && !touched[key]) return true;
                var r = checks[key]();
                show(key, r[0], r[1]);
                return r[0];
            }

            Object.keys(f).forEach(function (key) {
                f[key].addEventListener('input', function () {
                    // Mulai menampilkan pesan begitu pengguna mengetik di kolom itu
                    touched[key] = true;
                    run(key);
                    if (key === 'pw' && touched.pc) run('pc');
                });
                f[key].addEventListener('blur', function () { touched[key] = true; run(key); });
            });

            form.addEventListener('submit', function (e) {
                var firstBad = null;
                ['email', 'pw', 'pc', 'pin'].forEach(function (key) {
                    touched[key] = true;
                    if (!run(key, true) && !firstBad) firstBad = f[key];
                });
                if (firstBad) {
                    e.preventDefault();
                    firstBad.focus();
                    firstBad.scrollIntoView({ block: 'center', behavior: 'smooth' });
                }
            });
        })();
    </script>
@endsection
