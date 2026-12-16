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

    public function manualEdition(string $week): ?array
    {
        $snapshot = DB::table('weekly_newsletter_editions')->where('week', $week)
            ->whereNull('scheduled_at')->value('snapshot');

        return $snapshot === null ? null : json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);
    }

    public function freeze(array $edition, array $subscriberIds): ?array
    {
        return $this->persist($edition, $subscriberIds) ?? $this->manualEdition($edition['week']);
    }

    public function reserveSchedule(array $edition, array $recipients, array $approval, bool $production = false): bool
    {
        $column = $production ? 'production_recipients' : 'test_recipients';

        return $this->persist($edition, array_keys($recipients), $approval + [
            $column => json_encode($recipients, JSON_THROW_ON_ERROR),
        ]) !== null;
    }

    private function persist(array $edition, array $subscriberIds, array $metadata = []): ?array
    {
        return DB::transaction(function () use ($edition, $subscriberIds, $metadata) {
            $week = $edition['week'];
            $created = DB::table('weekly_newsletter_editions')->insertOrIgnore([
                'week' => $week,
                'snapshot' => json_encode($edition, JSON_THROW_ON_ERROR),
            ] + $metadata);

            if ($created === 0 && $metadata === []) {
                $cancelled = DB::table('weekly_newsletter_editions')->where('week', $week)
                    ->whereNotNull('cancelled_at')->whereNull('claimed_at')->lockForUpdate()->first();

                if ($cancelled !== null) {
                    $created = DB::table('weekly_newsletter_editions')->where('week', $week)
                        ->whereNotNull('cancelled_at')->whereNull('claimed_at')
                        ->update([
                            'snapshot' => json_encode($edition, JSON_THROW_ON_ERROR),
                            'cancelled_schedule' => json_encode($cancelled, JSON_THROW_ON_ERROR),
                            'fingerprint' => null,
                            'approved_by' => null,
                            'approved_automatically' => false,
                            'approved_at' => null,
                            'scheduled_at' => null,
                            'cancelled_at' => null,
                            'test_recipients' => null,
                            'production_recipients' => null,
                        ]);

                    if ($created === 1) {
                        DB::table('weekly_newsletter_deliveries')->where('week', $week)->delete();
                    }
                }
            }

            if ($created === 1) {
                foreach (array_chunk($subscriberIds, 250) as $chunk) {
                    DB::table('weekly_newsletter_deliveries')->insert(array_map(
                        fn ($id) => ['week' => $week, 'subscriber_id' => $id],
                        $chunk,
                    ));
                }
            }

            return $created === 1 ? $edition : null;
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
