<?php

namespace App\Filament\Concerns;

/**
 * Menyembunyikan menu dari navigasi super admin (user tanpa cafe).
 * User cafe (owner, manager, kasir) tidak terpengaruh sama sekali.
 */
trait HidesFromSuperAdminNav
{
    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->cafe_id !== null;
    }
}
