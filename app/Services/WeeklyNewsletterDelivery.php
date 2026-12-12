<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class WeeklyNewsletterDelivery
{
    public function edition(string $week): ?array
    {
        $snapshot = DB::table('weekly_newsletter_editions')->where('week', $week)->value('snapshot');

        return $snapshot === null ? null : json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);
    }

    public function freeze(array $edition, array $subscriberIds): array
    {
        return DB::transaction(function () use ($edition, $subscriberIds) {
            $week = $edition['week'];
            $created = DB::table('weekly_newsletter_editions')->insertOrIgnore([
                'week' => $week,
                'snapshot' => json_encode($edition, JSON_THROW_ON_ERROR),
            ]);

            if ($created === 1) {
                foreach (array_chunk($subscriberIds, 250) as $chunk) {
                    DB::table('weekly_newsletter_deliveries')->insert(array_map(
                        fn ($id) => ['week' => $week, 'subscriber_id' => $id],
                        $chunk,
                    ));
                }
            }

            return $this->edition($week);
        }, 3);
    }

    public function pendingSubscribers(string $week): array
    {
        return DB::table('weekly_newsletter_deliveries')
            ->where('week', $week)->where('status', 'pending')->pluck('subscriber_id')->all();
    }

    public function uncertainCount(string $week): int
    {
        return DB::table('weekly_newsletter_deliveries')
            ->where('week', $week)->where('status', 'uncertain')->count();
    }

    public function claim(string $week, int $subscriberId): bool
    {
        return DB::table('weekly_newsletter_deliveries')
            ->where('week', $week)->where('subscriber_id', $subscriberId)->where('status', 'pending')
            ->update(['status' => 'uncertain', 'attempted_at' => now()]) === 1;
    }

    public function markAccepted(string $week, int $subscriberId): void
    {
        DB::table('weekly_newsletter_deliveries')
            ->where('week', $week)->where('subscriber_id', $subscriberId)->where('status', 'uncertain')
            ->update(['status' => 'accepted']);
    }
}
