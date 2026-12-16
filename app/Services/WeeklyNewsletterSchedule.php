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

    public function automaticSendEnabled(): bool
    {
        return $this->enabled() && config('newsletter.weekly_schedule.automatic_send_enabled') === true;
    }

    public function automaticPilotEnabled(): bool
    {
        return $this->enabled()
            && ! $this->automaticSendEnabled()
            && config('newsletter.weekly_schedule.automatic_pilot_enabled') === true
            && count($this->allowlist()) === 1;
    }

    public function reserveAutomaticEdition(): void
    {
        $production = $this->automaticSendEnabled();
        $localTime = now(self::TIMEZONE);
        if ((! $production && ! $this->automaticPilotEnabled())
            || ! $localTime->isThursday() || $localTime->format('H:i') !== '09:00') {
            return;
        }

        $week = now()->startOfWeek()->format('Y-m-d');
        if ($this->delivery->edition($week) !== null) {
            return;
        }

        $allowlist = $production ? null : $this->allowlist();
        $recipients = $this->eligibleRecipients($allowlist);
        if ($recipients === [] || (! $production && array_values($recipients) !== $allowlist)) {
            return;
        }

        $edition = $this->editions->build();
        if (! $this->editions->isValid($edition, $week)) {
            return;
        }

        $this->delivery->reserveSchedule($edition, $recipients, [
            'fingerprint' => $this->editions->fingerprint($edition),
            'approved_automatically' => true,
            'approved_at' => $this->utcNow(),
            'scheduled_at' => $localTime->startOfMinute()->utc()->format('Y-m-d H:i:s'),
        ], $production);
    }

    public function reservations(): Builder
    {
        return DB::table('weekly_newsletter_editions')->whereNotNull('scheduled_at');
    }

    public function activeReservations(): Builder
    {
        return $this->reservations()->whereNull('cancelled_at');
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

        $recipients = $this->eligibleRecipients($allowlist);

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
        return $this->activeReservations()->whereNotNull('approved_at')
            ->whereNotNull('fingerprint')
            ->where('scheduled_at', '<=', $this->utcNow())
            ->where(function (Builder $approved) {
                $approved->where(fn (Builder $manual) => $manual
                    ->whereNull('production_recipients')
                    ->where('approved_automatically', false)->whereNotNull('approved_by'));

                if ($this->automaticSendEnabled() || $this->automaticPilotEnabled()) {
                    $approved->orWhere(function (Builder $automatic) {
                        $automatic->where('approved_automatically', true)
                            ->where('week', now()->startOfWeek()->format('Y-m-d'));

                        if ($this->automaticSendEnabled()) {
                            $automatic->whereNotNull('production_recipients');
                        } else {
                            $automatic->whereNull('production_recipients');
                        }
                    });
                }
            });
    }

    public function claim(string $week): void
    {
        $this->due()->where('week', $week)->whereNull('claimed_at')
            ->update(['claimed_at' => $this->utcNow()]);
    }

    public function permitsDelivery(string $week, array $edition, Newsletter $subscriber): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $row = $this->due()->where('week', $week)->whereNotNull('claimed_at')->first();
        if ($row === null || ! hash_equals($row->fingerprint, $this->editions->fingerprint($edition))) {
            return false;
        }

        return $this->matchesApprovedRecipient($row, $subscriber);
    }

    public function pendingDeliverySummary(object $row): ?string
    {
        if ($row->cancelled_at !== null || $row->scheduled_at > $this->utcNow()) {
            return null;
        }

        $pending = $this->delivery->pendingSubscribers($row->week);
        $count = count($pending);
        if ($count === 0) {
            return null;
        }

        $production = $row->production_recipients !== null;
        if (! $production && (! $this->enabled() || $this->allowlist() === [])) {
            return "Consegne bloccate: {$count} (invio di prova disabilitato o lista vuota).";
        }

        $automaticEnabled = $production ? $this->automaticSendEnabled() : $this->automaticPilotEnabled();
        if ($row->approved_automatically && (! $automaticEnabled
            || $row->week !== now()->startOfWeek()->format('Y-m-d'))) {
            return "Consegne bloccate: {$count} (modalità automatica disattivata o settimana conclusa).";
        }

        $edition = $this->delivery->edition($row->week);
        if (! $this->editions->isValid($edition, $row->week)
            || ! hash_equals($row->fingerprint ?? '', $this->editions->fingerprint($edition))) {
            return "Consegne bloccate: {$count} (edizione approvata non valida).";
        }

        if (! $this->editions->articlesArePublic($this->editions->articles($edition, $row->week))) {
            return "Consegne bloccate: {$count} (almeno un articolo approvato non è più pubblico).";
        }

        $eligible = Newsletter::whereIn('id', $pending)->eligibleForWeeklyDelivery()->get()
            ->filter(fn (Newsletter $subscriber) => $this->matchesApprovedRecipient($row, $subscriber))->count();
        $blocked = $count - $eligible;

        return $blocked > 0
            ? "Consegne in attesa: {$eligible}. Consegne bloccate: {$blocked} (destinatario non più idoneo o autorizzato)."
            : "Consegne in attesa: {$count}.";
    }

    private function eligibleRecipients(?array $allowlist): array
    {
        return Newsletter::query()
            ->eligibleForWeeklyDelivery()
            ->when($allowlist !== null, fn ($query) => $query->whereIn(DB::raw('LOWER(email)'), $allowlist))
            ->pluck('email', 'id')
            ->map($this->normalizeEmail(...))
            ->all();
    }

    private function matchesApprovedRecipient(object $row, Newsletter $subscriber): bool
    {
        $recipients = json_decode($row->production_recipients ?? $row->test_recipients ?? '[]', true);
        $email = $this->normalizeEmail($subscriber->email);

        return ($row->production_recipients !== null || in_array($email, $this->allowlist(), true))
            && ($recipients[$subscriber->id] ?? null) === $email;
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
