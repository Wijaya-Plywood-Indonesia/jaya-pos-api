<style>
    .wrap { max-width: 460px; margin: 18px auto 0; }
    .card { background: var(--card); border: 1px solid var(--line); border-radius: 20px; padding: 26px; }
    h1 { font-size: 24px; margin: 0 0 4px; }
    .sub { color: var(--muted); margin: 0 0 20px; font-size: 14px; }
    label.l { display: block; font-weight: 700; font-size: 13px; margin: 14px 0 6px; }
    input[type=text], input[type=email], input[type=password] {
        width: 100%; padding: 12px 14px; border-radius: 11px; border: 1.5px solid var(--line);
        background: var(--field); color: var(--text); font-size: 15px; font-family: inherit;
    }
    input:focus { outline: none; border-color: var(--red); }
    input.code { font-size: 28px; font-weight: 800; letter-spacing: 10px; text-align: center; }
    .hint { color: var(--muted); font-size: 12.5px; margin-top: 5px; }
    .err { color: #dc2626; font-size: 13px; margin-top: 5px; font-weight: 600; }
    .ok { background: rgba(22,163,74,.09); border: 1px solid rgba(22,163,74,.35); color: #166534; border-radius: 11px; padding: 11px 13px; font-size: 13.5px; margin-bottom: 14px; }
    .submit { width: 100%; margin-top: 22px; }
    .linkbtn { background: none; border: 0; padding: 0; color: var(--red); font-weight: 700; font-size: 14px; cursor: pointer; font-family: inherit; }
    .row { text-align: center; margin-top: 16px; font-size: 14px; color: var(--muted); }
</style>
@include('auth._reveal')
