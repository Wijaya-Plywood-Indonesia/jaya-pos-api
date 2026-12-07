<?php

namespace App\Filament\Resources\Cafes\Pages;

use App\Filament\Resources\Cafes\CafeResource;
use App\Models\Order;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;

// Super admin: ringkasan satu cafe. Tidak menampilkan omset atau isi transaksi, hanya jumlah.
class DetailCafe extends Page
{
    use InteractsWithRecord;

    protected static string $resource = CafeResource::class;

    protected string $view = 'filament.resources.cafes.pages.detail-cafe';

    protected static ?string $title = 'Detail Cafe';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return $this->record->name;
    }

    public function getSubheading(): ?string
    {
        return 'Kode cafe: ' . $this->record->slug;
    }

    public function toggleActive(): void
    {
        $this->record->update(['is_active' => ! $this->record->is_active]);
        $this->record->refresh();

        Notification::make()
            ->title($this->record->is_active
                ? 'Cafe diaktifkan kembali. Staf perlu login ulang di tablet.'
                : 'Cafe dinonaktifkan. Login web dan aplikasi diblokir, token tablet dicabut.')
            ->success()
            ->send();
    }

    public function ringkas(): array
    {
        $cafe = $this->record;
        $owner = $cafe->owner;

        return [
            'owner' => $owner?->email,
            'terverifikasi' => $cafe->registered_via !== 'self' ? 'Dibuat admin' : ($owner?->email_verified_at ? 'Terverifikasi' : 'Belum diverifikasi'),
            'cara' => $cafe->registered_via === 'self' ? 'Daftar sendiri' : 'Dibuat admin',
            'outlet' => $cafe->outlets()->count(),
            'transaksi' => Order::where('cafe_id', $cafe->id)->count(),
            'transaksiTerakhir' => Order::where('cafe_id', $cafe->id)->max('ordered_at'),
        ];
    }

    public function pengguna()
    {
        return $this->record->users()->with('roles')->orderBy('name')->get();
    }

    /** Satu baris per akun + perangkat, hanya sesi yang masih berlaku. */
    public function perangkat()
    {
        return DB::table('personal_access_tokens as t')
            ->join('users as u', 'u.id', '=', 't.tokenable_id')
            ->where('t.tokenable_type', User::class)
            ->where('u.cafe_id', $this->record->id)
            ->where(fn ($q) => $q->whereNull('t.expires_at')->orWhere('t.expires_at', '>', now()))
            ->orderByDesc('t.last_used_at')
            ->orderByDesc('t.created_at')
            ->get(['u.name as user_name', 't.name as device', 't.app_version', 't.last_used_at', 't.tokenable_id'])
            ->unique(fn ($r) => $r->tokenable_id . '|' . $r->device)
            ->values();
    }

    public function aktivitas()
    {
        $userIds = $this->record->users()->pluck('id');

        return DB::table('activity_log as a')
            ->leftJoin('users as u', function ($j) {
                $j->on('u.id', '=', 'a.causer_id')->where('a.causer_type', '=', User::class);
            })
            ->where(function ($q) use ($userIds) {
                $q->where(fn ($s) => $s->where('a.subject_type', $this->record::class)->where('a.subject_id', $this->record->id))
                    ->orWhere(fn ($c) => $c->where('a.causer_type', User::class)->whereIn('a.causer_id', $userIds));
            })
            ->orderByDesc('a.id')
            ->limit(15)
            ->get(['a.description', 'a.created_at', 'u.name as pelaku']);
    }
}
