<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class NewsletterPreviewController extends Controller
{
    public function preview()
    {
        $topRead = Article::published()
            ->where('published_at', '>=', now()->subDays(7))
            ->orderByDesc('views')->limit(3)->get();

        if ($topRead->count() < 3) {
            $topRead = Article::published()->orderByDesc('views')->limit(3)->get();
        }

        $latest = Article::published()
            ->whereNotIn('id', $topRead->pluck('id'))
            ->orderByDesc('published_at')->limit(2)->get();

        $articles = $topRead->merge($latest);

        return view('admin.newsletter-preview', compact('articles'));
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
        ], [
            'confirm_send.required' => 'Conferma richiesta: nessuna email inviata.',
            'confirm_send.accepted' => 'Conferma richiesta: nessuna email inviata.',
        ]);

        Artisan::call('newsletter:send', ['--confirm' => true]);
        $output = Artisan::output();

        return redirect()->route('admin.newsletter')
            ->with('success', 'Newsletter inviata! '.trim($output));
    }
}
