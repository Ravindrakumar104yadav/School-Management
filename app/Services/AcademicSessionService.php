<?php

namespace App\Services;

use App\Models\AcademicSession;
use Illuminate\Support\Facades\DB;

class AcademicSessionService
{
    public function activate(AcademicSession $session): void
    {
        DB::transaction(function () use ($session): void {
            AcademicSession::query()->lockForUpdate()->get();
            AcademicSession::query()->whereKeyNot($session->getKey())->update(['is_active' => false]);
            $session->update(['is_active' => true]);
        });
    }
}
