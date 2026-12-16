<?php

namespace App\Filament\Resources\Cafes\Pages;

use App\Filament\Resources\Cafes\CafeResource;
use App\Models\CafeNote;
use App\Models\Order;
use App\Models\User;
use App\Support\ActivityLogger;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

    // Isi kolom catatan baru
    public string $catatanBaru = '';

    public function getTitle(): string
    {
        return $this->record->name;
    }

    public function getSubheading(): ?string
    {
        return 'Kode cafe: ' . $this->record->slug;
    }

    protected function getHeaderActions(): array
    {
        $owner = $this->record->owner;

        return [
            // Bantuan untuk owner yang salah mengetik email atau kehilangan akses emailnya.
            // Super admin tidak pernah mengatur password: owner memakai "Lupa password?" dengan email baru.
            Action::make('ubahEmailOwner')
                ->label('Ubah email owner')
                ->icon('heroicon-o-envelope')
                ->color('gray')
                ->visible(fn () => $owner !== null)
                ->modalHeading('Ubah email owner')
                ->modalDescription('Pakai hanya bila owner salah mengetik email atau tidak bisa lagi membuka emailnya, dan identitasnya sudah kamu pastikan. Setelah diubah, owner memakai "Lupa password?" dengan email baru untuk membuat password. Perubahan ini tercatat di Log Aktivitas.')
                ->modalSubmitActionLabel('Ubah email')
                ->schema([
                    TextInput::make('email')
                        ->label('Email baru')
                        ->email()
                        ->required()
                        ->maxLength(120)
                        ->rules(fn () => [Rule::unique('users', 'email')->ignore($owner?->id)])
                        ->validationMessages(['unique' => 'Email ini sudah dipakai akun lain.']),
                ])
                ->action(function (array $data) {
                    $owner = $this->record->owner;

                    if (! $owner) {
                        return;
                    }

                    $old = $owner->email;
                    $new = strtolower(trim($data['email']));

                    $owner->email = $new;

                    // Cafe daftar sendiri: email baru harus dibuktikan lewat kode verifikasi
                    if ($this->record->registered_via === 'self') {
                        $owner->email_verified_at = null;
                    }

                    $owner->save();

                    ActivityLogger::record('cafe', 'Email owner diubah oleh super admin', $this->record, [
                        'nama' => $this->record->name,
                        'dari' => $old,
                        'ke' => $new,
                    ]);

                    Notification::make()
                        ->title('Email owner diubah')
                        ->body('Minta owner membuka halaman masuk, memilih "Lupa password?", dan memakai email baru.')
                        ->success()
                        ->send();
                }),
        ];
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

    /** @return \Illuminate\Support\Collection<int, CafeNote> */
    public function catatan()
    {
        return CafeNote::with('author:id,name')
            ->where('cafe_id', $this->record->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    public function tambahCatatan(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $isi = trim($this->catatanBaru);

        if ($isi === '') {
            return;
        }

        CafeNote::create([
            'cafe_id' => $this->record->id,
            'user_id' => auth()->id(),
            'body' => mb_substr($isi, 0, 1000),
        ]);

        $this->catatanBaru = '';

        Notification::make()->title('Catatan disimpan')->success()->send();
    }

    public function hapusCatatan(int $id): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        // Hanya catatan milik cafe yang sedang dibuka
        CafeNote::where('cafe_id', $this->record->id)->whereKey($id)->delete();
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
