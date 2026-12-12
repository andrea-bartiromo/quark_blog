<?php

namespace App\Services;

use App\Models\Newsletter;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WeeklyNewsletterSchedule
{
    public const TIMEZONE = 'Europe/Rome';

    public function __construct(private WeeklyNewsletterDelivery $delivery, private WeeklyNewsletterEdition $editions) {}

    public function enabled(): bool
    {
        return config('newsletter.weekly_schedule.enabled') === true;
    }

    public function allowlist(): array
    {
        return array_values(array_unique(array_filter(array_map(
            $this->normalizeEmail(...),
            config('newsletter.weekly_schedule.test_recipients', []),
        ))));
    }

    public function reservations(): Builder
    {
        return DB::table('weekly_newsletter_editions')->whereNotNull('scheduled_at');
    }

    public function approve(string $fingerprint, string $localTime, int $approver): void
    {
        $allowlist = $this->allowlist();
        if (! $this->enabled() || $allowlist === []) {
            throw ValidationException::withMessages(['schedule' => 'Invio programmato disabilitato o lista di prova vuota.']);
        }

        $time = $this->parseLocalTime($localTime);
        $edition = $this->editions->build();
        if (! $this->editions->isValid($edition) || ! hash_equals($this->editions->fingerprint($edition), $fingerprint)) {
            throw ValidationException::withMessages(['schedule' => 'Edizione cambiata o vuota. Riapri l’anteprima.']);
        }

        $recipients = Newsletter::query()
            ->eligibleForWeeklyDelivery()
            ->whereIn(DB::raw('LOWER(email)'), $allowlist)
            ->pluck('email', 'id')
            ->map($this->normalizeEmail(...))
            ->all();

        if (count($recipients) !== count($allowlist) || array_diff($allowlist, $recipients) !== []) {
            throw ValidationException::withMessages(['schedule' => 'Tutti i recapiti di prova devono appartenere a iscrizioni confermate e idonee.']);
        }

        if (! $this->delivery->reserveSchedule($edition, $recipients, [
            'fingerprint' => $fingerprint,
            'approved_by' => $approver,
            'approved_at' => $this->utcNow(),
            'scheduled_at' => $time->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ])) {
            throw ValidationException::withMessages(['schedule' => 'La settimana è già riservata nel registro delle consegne.']);
        }
    }

    public function cancel(string $week): bool
    {
        return $this->reservations()->where('week', $week)
            ->whereNull('claimed_at')->whereNull('cancelled_at')
            ->update(['cancelled_at' => $this->utcNow()]) === 1;
    }

    public function due(): Builder
    {
        return $this->reservations()->whereNotNull('approved_by')->whereNotNull('approved_at')
            ->whereNotNull('fingerprint')->whereNull('cancelled_at')
            ->where('scheduled_at', '<=', $this->utcNow());
    }

    public function claim(string $week): void
    {
        $this->due()->where('week', $week)->whereNull('claimed_at')
            ->update(['claimed_at' => $this->utcNow()]);
    }

    public function permitsDelivery(string $week, array $edition, Newsletter $subscriber): bool
    {
        if (! $this->enabled() || ! in_array($this->normalizeEmail($subscriber->email), $this->allowlist(), true)) {
            return false;
        }

        $row = $this->due()->where('week', $week)->whereNotNull('claimed_at')->first();
        if ($row === null || ! hash_equals($row->fingerprint, $this->editions->fingerprint($edition))) {
            return false;
        }

        $recipients = json_decode($row->test_recipients ?? '[]', true);

        return ($recipients[$subscriber->id] ?? null) === $this->normalizeEmail($subscriber->email);
    }

    private function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private function utcNow(): string
    {
        return now('UTC')->format('Y-m-d H:i:s');
    }

    private function parseLocalTime(string $value): DateTimeImmutable
    {
        $zone = new DateTimeZone(self::TIMEZONE);
        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $zone);

        if ($time === false || $time->format('Y-m-d\TH:i') !== $value || $time->getTimestamp() <= now()->timestamp) {
            throw ValidationException::withMessages(['scheduled_at' => 'Indica un orario futuro valido in Europe/Rome.']);
        }

        // A repeated wall-clock hour at the end of DST has two possible UTC instants.
        foreach ([-3600, 3600] as $shift) {
            if ($time->setTimestamp($time->getTimestamp() + $shift)->format('Y-m-d\TH:i') === $value) {
                throw ValidationException::withMessages(['scheduled_at' => 'Orario ambiguo per il cambio dell’ora. Scegli un altro orario.']);
            }
        }

        return $time;
    }
}
