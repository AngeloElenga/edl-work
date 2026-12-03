<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Pilote de développement : le SMS est écrit dans storage/logs/laravel.log.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $to, string $message): void
    {
        Log::info('[SMS] '.$to.' : '.$message);
    }
}
