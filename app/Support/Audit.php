<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/** Writes what a staff member changed in the console (who, what, on which record), for the audit log. */
class Audit
{
    public static function log(string $action, ?Model $subject = null, array $details = []): void
    {
        try {
            AuditLog::create([
                'user_id' => auth('web')->id(),
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'details' => $details ?: null,
                'ip' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            report($e); // the log must never stop the change itself
        }
    }
}
