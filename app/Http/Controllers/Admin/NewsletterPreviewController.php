<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WeeklyNewsletterDelivery;
use App\Services\WeeklyNewsletterEdition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class NewsletterPreviewController extends Controller
{
    public function preview()
    {
        $service = app(WeeklyNewsletterEdition::class);
        $week = now()->startOfWeek()->format('Y-m-d');
        $edition = app(WeeklyNewsletterDelivery::class)->edition($week) ?? $service->build();
        $articles = $service->articles($edition);
        $editionHash = $service->fingerprint($edition);

        return view('admin.newsletter-preview', compact('articles', 'editionHash'));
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
