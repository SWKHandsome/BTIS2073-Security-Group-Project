<?php

namespace App\Services;

use App\Models\SecurityLog;

class SecurityLogger
{
    /**
     * Persist a security audit event in the security_logs table.
     */
    public function log(
        string $eventType,
        string $severity,
        ?int $userId,
        string $ipAddress,
        string $detail,
    ): SecurityLog {
        return SecurityLog::create([
            'user_id' => $userId,
            'ip_address' => $ipAddress,
            'event_type' => $eventType,
            'severity' => $severity,
            'detail' => $detail,
        ]);
    }
}
