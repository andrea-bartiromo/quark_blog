<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WeeklyNewsletterDelivery;
use App\Services\WeeklyNewsletterEdition;
use App\Services\WeeklyNewsletterSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class NewsletterPreviewController extends Controller
{
    public function preview(WeeklyNewsletterSchedule $schedule)
    {
        $service = app(WeeklyNewsletterEdition::class);
        $week = now()->startOfWeek()->format('Y-m-d');
        $delivery = app(WeeklyNewsletterDelivery::class);
        $reserved = $schedule->activeReservations()->where('week', $week)->exists();
        $frozen = $reserved ? $delivery->edition($week) : $delivery->manualEdition($week);
        $edition = $frozen ?? $service->build();
        $articles = $service->articles($edition);
        $editionHash = $service->fingerprint($edition);

        $canSchedule = $delivery->edition($week) === null;
        $schedules = $schedule->reservations()->orderByDesc('scheduled_at')->paginate(10);
        $uncertain = app(WeeklyNewsletterDelivery::class);
        $scheduleEnabled = $schedule->enabled();
        $testRecipients = $schedule->allowlist();

        return view('admin.newsletter-preview', compact(
            'articles', 'editionHash', 'reserved', 'canSchedule', 'schedules', 'uncertain', 'scheduleEnabled', 'testRecipients', 'schedule',
        ));
    }

    public function schedule(Request $request, WeeklyNewsletterSchedule $schedule)
    {
        $data = $request->validate([
            'confirm_schedule' => ['required', 'accepted'],
            'edition_hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i'],
        ]);

        $schedule->approve($data['edition_hash'], $data['scheduled_at'], $request->user()->id);

        return redirect()->route('admin.newsletter.preview')->with('success', 'Edizione approvata e programmata.');
    }

    public function cancelSchedule(string $week, WeeklyNewsletterSchedule $schedule)
    {
        if (! $schedule->cancel($week)) {
            return redirect()->route('admin.newsletter.preview')
                ->with('error', 'Programmazione non disponibile o già presa in carico.');
        }

        return redirect()->route('admin.newsletter.preview')->with('success', 'Programmazione annullata.');
    }

    public function send(Request $request)
    {
        // Gate di sicurezza P0 (kairus.it): l'unico punto admin che può
        // innescare un invio reale. Stessa config fail-closed del comando
        // (nessuna configurazione mancante deve poter abilitare un invio),
        // più una conferma esplicita lato form — non solo il dialog JS del
        // bottone, che è un attrito per l'utente ma non un controllo di
        // sicurezza lato server.
        if (! config('newsletter.weekly_send.enabled', false)) {
            return redirect()->route('admin.newsletter.preview')
                ->with('error', 'Invio disabilitato: nessuna email inviata. Contattare chi gestisce la configurazione di produzione per abilitare NEWSLETTER_WEEKLY_SEND_ENABLED.');
        }

        $request->validate([
            'confirm_send' => ['required', 'accepted'],
            'edition_hash' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
        ], [
            'confirm_send.required' => 'Conferma richiesta: nessuna email inviata.',
            'confirm_send.accepted' => 'Conferma richiesta: nessuna email inviata.',
        ]);

        $code = Artisan::call('newsletter:send', [
            '--confirm' => true,
            '--edition' => $request->input('edition_hash'),
        ]);
        $output = Artisan::output();

        if ($code !== 0) {
            return redirect()->route('admin.newsletter.preview')
                ->with('error', trim($output));
        }

        return redirect()->route('admin.newsletter')
            ->with('success', trim($output));
    }
}
