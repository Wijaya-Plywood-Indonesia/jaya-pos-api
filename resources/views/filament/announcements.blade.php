@php
    $palette = [
        'info' => ['bg' => '#eff6ff', 'bd' => '#bfdbfe', 'tx' => '#1e3a8a'],
        'peringatan' => ['bg' => '#fffbeb', 'bd' => '#fde68a', 'tx' => '#78350f'],
        'penting' => ['bg' => '#fef2f2', 'bd' => '#fecaca', 'tx' => '#7f1d1d'],
    ];
@endphp
<div x-data="{
        hidden: (() => { try { return JSON.parse(localStorage.getItem('mawra-ann-hidden') || '[]'); } catch (e) { return []; } })(),
        hide(id) { this.hidden.push(id); try { localStorage.setItem('mawra-ann-hidden', JSON.stringify(this.hidden)); } catch (e) {} }
    }" style="display:flex;flex-direction:column;gap:10px;margin:16px 0">
    @foreach ($items as $a)
        @php($c = $palette[$a->level] ?? $palette['info'])
        <div x-show="!hidden.includes({{ $a->id }}.toString() + '-{{ $a->updated_at?->timestamp }}')" x-cloak
             style="display:flex;gap:12px;align-items:flex-start;justify-content:space-between;background:{{ $c['bg'] }};border:1px solid {{ $c['bd'] }};color:{{ $c['tx'] }};border-radius:12px;padding:12px 16px;font-size:14px;line-height:1.5">
            <div>
                <strong>{{ $a->title }}</strong>
                @if ($a->message)<div style="margin-top:2px">{{ $a->message }}</div>@endif
            </div>
            <button type="button" aria-label="Tutup"
                    x-on:click="hide({{ $a->id }}.toString() + '-{{ $a->updated_at?->timestamp }}')"
                    style="background:none;border:0;cursor:pointer;font-size:20px;line-height:1;color:inherit;opacity:.6">&times;</button>
        </div>
    @endforeach
</div>