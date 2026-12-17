<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

class RecordLoginSession
{
    public function handle(Login $event): void
    {
        $now = now()->timestamp;

        session()->put([
            'auth.login_at' => $now,
            'auth.last_activity_at' => $now,
        ]);
    }
}
