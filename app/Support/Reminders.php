<?php

namespace App\Support;

use App\Mail\ReminderMail;
use App\Models\License;
use App\Models\Trial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The reminder emails (run daily by `php artisan xpro:reminders`): a licence's year of updates ends in 30 days,
 * in 7 days, or has ended; a trial (that left an email) ends in 3 days. Each is sent once.
 */
class Reminders
{
    public static function send(): array
    {
        $sent = ['updates_30' => 0, 'updates_7' => 0, 'updates_ended' => 0, 'trial_3' => 0];
        $today = now()->startOfDay();

        $licences = License::with('customer')->where('status', 'active')->whereNotNull('updates_until')
            ->whereDate('updates_until', '>=', $today->copy()->subDays(1)->toDateString())
            ->whereDate('updates_until', '<=', $today->copy()->addDays(30)->toDateString())->get();
        foreach ($licences as $l) {
            $days = (int) $today->diffInDays($l->updates_until, false);
            $kind = match (true) { $days < 0 => 'updates_ended', $days <= 7 => 'updates_7', default => 'updates_30' };
            if ($kind === 'updates_30' && $days < 25) {
                continue; // joined late: wait for the 7-day email
            }
            $product = $l->productName();
            $ok = self::once($kind, 'license', $l->id, $l->customer->email, new ReminderMail(
                $kind === 'updates_ended' ? "Your {$product} updates have ended" : "Your {$product} updates end on {$l->updates_until->format('j F')}",
                $kind === 'updates_ended'
                    ? "Licence {$l->key} keeps working, but new versions now need another year of updates. Renew any time from your account."
                    : "Licence {$l->key} gets new versions until {$l->updates_until->format('j F Y')}. Renew now to keep getting new features and fixes; the new year starts when the current one ends.",
                'Renew updates', route('buy', Licensing::renewalPlan($l->product)),
                $kind === 'updates_ended' ? "{$product}: your updates have ended" : "{$product}: your updates end soon",
            ));
            $sent[$kind] += $ok ? 1 : 0;
        }

        $trials = Trial::whereNotNull('email')->whereBetween('expires_at', [now(), now()->addDays(3)])->get();
        foreach ($trials as $t) {
            $product = Licensing::productName($t->product);
            $ok = self::once('trial_3', 'trial', $t->id, $t->email, new ReminderMail(
                "Your {$product} trial ends on {$t->expires_at->format('j F')}",
                "We hope {$product} has served your church well. Buy a licence before then and activate it in the same app: nothing to reinstall, and everything you prepared stays.",
                'See pricing', route($t->product === 'timer' ? 'timer' : 'pricing'),
                "{$product}: your trial ends in 3 days",
            ));
            $sent['trial_3'] += $ok ? 1 : 0;
        }
        return $sent;
    }

    private static function once(string $kind, string $type, int $id, string $email, ReminderMail $mail): bool
    {
        if (DB::table('reminders')->where(['kind' => $kind, 'subject_type' => $type, 'subject_id' => $id])->exists()) {
            return false;
        }
        try {
            Mail::to($email)->send($mail);
        } catch (Throwable $e) {
            report($e);
            return false;
        }
        DB::table('reminders')->insert(['kind' => $kind, 'subject_type' => $type, 'subject_id' => $id, 'email' => $email, 'sent_at' => now()]);
        return true;
    }
}
