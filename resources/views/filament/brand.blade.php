<div class="jaya-brand">
    <img src="{{ asset('images/brand/mawra-icon.png') }}" alt="" width="36" height="36" style="width:36px;height:36px;border-radius:10px;display:block">
    @if (!empty($name))
        {{-- Pengguna cafe: logo Mawra + nama cafe --}}
        <span class="jaya-brand-name">{{ $name }}</span>
    @else
        {{-- Halaman masuk dan super admin --}}
        <span class="jaya-brand-name">Mawra POS</span>
    @endif
</div>
