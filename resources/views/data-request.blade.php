@extends('layouts.public')

@section('title', 'Permintaan data · Mawra POS')

@section('head')
    <style>
        .wrap { max-width: 560px; margin: 18px auto 0; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 20px; padding: 26px; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        .sub { color: var(--muted); margin: 0 0 20px; font-size: 14px; line-height: 1.55; }
        label.l { display: block; font-weight: 700; font-size: 13px; margin: 14px 0 6px; }
        input[type=text], input[type=email], select, textarea {
            width: 100%; padding: 12px 14px; border-radius: 11px; border: 1.5px solid var(--line);
            background: var(--field); color: var(--text); font-size: 15px; font-family: inherit;
        }
        textarea { resize: vertical; min-height: 90px; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--red); }
        .hint { color: var(--muted); font-size: 12.5px; margin-top: 5px; }
        .err { color: #dc2626; font-size: 13px; margin-top: 5px; font-weight: 600; }
        .terms { display: flex; gap: 10px; align-items: flex-start; margin-top: 18px; font-size: 13.5px; }
        .terms input { margin-top: 3px; accent-color: var(--red); }
        .submit { width: 100%; margin-top: 22px; }
        .hp { position: absolute; left: -9999px; height: 0; overflow: hidden; }
        .ok { background: #f0fdf4; border: 1px solid #bbf7d0; color: #14532d; border-radius: 13px; padding: 16px 18px; font-size: 14.5px; line-height: 1.55; }
        .note { background: #fffbeb; border: 1px solid #fde68a; color: #78350f; border-radius: 11px; padding: 10px 14px; font-size: 13px; margin: 0 0 6px; }
    </style>
@endsection

@section('content')
    <div class="wrap">
        <div class="card">
            <h1>Permintaan data</h1>
            <p class="sub">Ajukan penghapusan, salinan, atau perbaikan data cafe dan akunmu di Mawra POS. Kami memeriksa identitasmu lebih dulu, dan berupaya menyelesaikannya dalam {{ \App\Models\DataRequest::TARGET_HARI_KERJA }} hari kerja. Lihat <a href="/privasi">Kebijakan privasi</a> untuk penjelasan lengkap.</p>

            @if (session('ok'))
                <div class="ok">
                    <b>Permintaanmu sudah kami terima.</b><br>
                    Kami akan menghubungimu lewat email untuk verifikasi identitas sebelum melakukan tindakan apa pun. Cek juga folder spam bila konfirmasi belum masuk.
                </div>
            @else
                <form method="POST" action="{{ route('permintaan-data.kirim') }}" novalidate>
                    @csrf

                    @if ($errors->any())
                        <div class="note">Ada isian yang perlu diperbaiki.</div>
                    @endif

                    {{-- Jebakan bot, jangan diisi --}}
                    <div class="hp" aria-hidden="true">
                        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <label class="l" for="type">Jenis permintaan</label>
                    <select id="type" name="type" required>
                        <option value="">Pilih jenis</option>
                        @foreach (\App\Models\DataRequest::JENIS as $key => $label)
                            <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type')<div class="err">{{ $message }}</div>@enderror

                    <label class="l" for="name">Nama</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="80" autocomplete="name" required>
                    @error('name')<div class="err">{{ $message }}</div>@enderror

                    <label class="l" for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="120" autocomplete="email" placeholder="nama@email.com" required>
                    <div class="hint">Pakai email yang terdaftar di akun Mawra POS-mu. Kami menghubungimu di alamat ini.</div>
                    @error('email')<div class="err">{{ $message }}</div>@enderror

                    <label class="l" for="cafe_name">Nama cafe <span style="font-weight:400">(bila ada)</span></label>
                    <input type="text" id="cafe_name" name="cafe_name" value="{{ old('cafe_name') }}" maxlength="80">
                    @error('cafe_name')<div class="err">{{ $message }}</div>@enderror

                    <label class="l" for="notes">Keterangan <span style="font-weight:400">(opsional)</span></label>
                    <textarea id="notes" name="notes" maxlength="1000" placeholder="Misalnya data apa yang ingin dihapus atau diperbaiki.">{{ old('notes') }}</textarea>
                    <div class="hint">Jangan menulis password, PIN, atau nomor kartu di sini.</div>
                    @error('notes')<div class="err">{{ $message }}</div>@enderror

                    <label class="terms">
                        <input type="checkbox" name="confirm" value="1" @checked(old('confirm'))>
                        <span>Saya pemilik data ini atau pihak yang berwenang mewakilinya, dan saya paham bahwa penghapusan data tidak dapat dibatalkan.</span>
                    </label>
                    @error('confirm')<div class="err">{{ $message }}</div>@enderror

                    <button class="btn primary submit" type="submit">Kirim permintaan</button>
                </form>
            @endif
        </div>
    </div>
@endsection
