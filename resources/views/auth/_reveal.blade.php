{{-- Ikon mata "tampilkan/sembunyikan" untuk semua kolom password di halaman publik --}}
<style>
    .pw-wrap { position: relative; display: block; }
    .pw-wrap input { padding-right: 46px !important; }
    .pw-eye { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: 36px; height: 36px; border: 0; background: transparent; color: var(--muted); cursor: pointer; display: flex; align-items: center; justify-content: center; border-radius: 9px; }
    .pw-eye:hover { color: var(--text); background: rgba(128,128,128,.12); }
    .pw-eye svg { width: 20px; height: 20px; }
    .pw-eye .off { display: none; }
    .pw-eye.on .off { display: block; }
    .pw-eye.on .shown { display: none; }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var eye = '<svg class="shown" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>'
            + '<svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A10.4 10.4 0 0 1 12 4c6.5 0 10 7 10 7a18.6 18.6 0 0 1-2.16 3.19M1 1l22 22"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>';

        document.querySelectorAll('input[type=password]').forEach(function (input) {
            var wrap = document.createElement('div');
            wrap.className = 'pw-wrap';
            input.parentNode.insertBefore(wrap, input);
            wrap.appendChild(input);

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pw-eye';
            btn.setAttribute('aria-label', 'Tampilkan atau sembunyikan');
            btn.setAttribute('tabindex', '-1');
            btn.innerHTML = eye;
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.classList.toggle('on', show);
                input.focus();
            });
            wrap.appendChild(btn);
        });
    });
</script>
