@extends('layouts.admin')
@section('title', 'Anteprima newsletter')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Newsletter</h1>

  <div style="display:flex;gap:.5rem;">
    <a href="{{ route('admin.newsletter') }}" class="btn btn--secondary" style="font-size:.78rem;">
      ← Iscritti
    </a>

    @if($reserved)
      <span>Edizione riservata alla programmazione</span>
    @elseif(config('newsletter.weekly_send.enabled', false))
      <form method="POST"
            action="{{ route('admin.newsletter.send-now') }}"
            onsubmit="return confirm('Inviare la newsletter ora a tutti gli iscritti confermati? Questa azione è reale e irreversibile.')">
        @csrf
        <input type="hidden" name="edition_hash" value="{{ $editionHash }}">
        <label style="display:flex;align-items:center;gap:.4rem;font-size:.78rem;margin-bottom:.5rem;">
          <input type="checkbox" name="confirm_send" value="1" required>
          Confermo l'invio reale a tutti gli iscritti confermati
        </label>
        <button type="submit" class="btn btn--primary" style="font-size:.78rem;">
          📧 Invia ora
        </button>
      </form>
    @else
      <span class="btn btn--secondary" style="font-size:.78rem;opacity:.6;cursor:not-allowed;" title="Invio disabilitato: NEWSLETTER_WEEKLY_SEND_ENABLED non è impostata o è falsa.">
        📧 Invio disabilitato
      </span>
    @endif
  </div>
</div>

@if(session('success'))
  <p role="status">{{ session('success') }}</p>
@endif

@if(session('error'))
  <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;
              padding:.85rem 1.1rem;margin-bottom:1.5rem;font-size:.82rem;color:#991b1b;">
    {{ session('error') }}
  </div>
@endif

@if($errors->any())
  <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;
              padding:.85rem 1.1rem;margin-bottom:1.5rem;font-size:.82rem;color:#991b1b;">
    {{ $errors->first() }}
  </div>
@endif

<section class="admin-card" aria-labelledby="newsletter-schedule-title">
  <h2 id="newsletter-schedule-title">Invio programmato</h2>
  @if($schedule->automaticSendEnabled())
    <p>Invio automatico agli iscritti confermati ogni giovedì alle 09:00 (Europe/Rome).</p>
  @elseif($schedule->automaticPilotEnabled())
    <p>Pilota automatico attivo ogni giovedì alle 09:00 (Europe/Rome) per {{ $testRecipients[0] }}.</p>
  @endif
  @if($scheduleEnabled && $testRecipients !== [] && $canSchedule && $articles->isNotEmpty())
    <p>Destinatari di prova: {{ implode(', ', $testRecipients) }}</p>
    <form method="POST" action="{{ route('admin.newsletter.schedule') }}">
      @csrf
      <input type="hidden" name="edition_hash" value="{{ $editionHash }}">
      <label for="newsletter-scheduled-at">Data e ora (Europe/Rome)</label>
      <input id="newsletter-scheduled-at" type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required>
      <label><input type="checkbox" name="confirm_schedule" value="1" required> Approvo l’edizione mostrata per l’invio di prova</label>
      <button type="submit" class="btn btn--primary">Approva e programma</button>
    </form>
  @elseif(!$scheduleEnabled || $testRecipients === [])
    <p>Invio programmato disabilitato o lista di prova vuota.</p>
  @endif

  @foreach($schedules as $entry)
    <p>
      {{ $entry->week }} · {{ \Illuminate\Support\Carbon::parse($entry->scheduled_at, 'UTC')->tz('Europe/Rome')->format('d/m/Y H:i T') }}
      · {{ $entry->cancelled_at ? 'Annullata' : ($entry->claimed_at ? 'Presa in carico' : 'In attesa') }}
      @if($entry->production_recipients !== null)
        · Invio automatico agli iscritti confermati
      @elseif($entry->approved_automatically)
        · Pilota automatico
      @endif
      · Esiti da verificare: {{ $uncertain->uncertainCount($entry->week) }}
      @if($pendingSummary = $schedule->pendingDeliverySummary($entry))
        · {{ $pendingSummary }}
      @endif
    </p>
    @if(!$entry->cancelled_at && !$entry->claimed_at)
      <form method="POST" action="{{ route('admin.newsletter.schedule.cancel', $entry->week) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn--secondary">Annulla programmazione del {{ $entry->week }}</button>
      </form>
    @endif
  @endforeach
  {{ $schedules->links() }}
</section>

{{-- Info articoli --}}
<div style="background:#f0fdfa;border:1px solid #99f6e4;border-radius:8px;
            padding:.85rem 1.1rem;margin-bottom:1.5rem;font-size:.82rem;color:#0f766e;">
  <strong>Articoli selezionati automaticamente:</strong>
  Fino a 3 articoli per visualizzazioni registrate negli ultimi 7 giorni;
  se insufficienti, integrazione con i più letti storici. Poi fino a 2 recenti, senza duplicati.
  Se i contenuti cambiano prima della conferma, occorre rivedere la preview.
</div>

{{-- Dashboard newsletter --}}
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.5rem;">

  <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:1rem;">
    <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:#6b7280;margin-bottom:.35rem;">
      Articoli inclusi
    </div>
    <div style="font-size:1.8rem;font-weight:900;color:#111827;">
      {{ $articles->count() }}
    </div>
  </div>

  <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:1rem;">
    <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:#6b7280;margin-bottom:.35rem;">
      Selezione
    </div>
    <div style="font-size:.9rem;font-weight:700;color:#111827;">
      3 più letti + 2 recenti
    </div>
  </div>

  <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:1rem;">
    <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:#6b7280;margin-bottom:.35rem;">
      Invio programmato
    </div>
    <div style="font-size:.9rem;font-weight:700;">
      @if($schedule->automaticSendEnabled())
        Iscritti confermati · Giovedì alle 09:00
      @elseif($schedule->automaticPilotEnabled())
        Solo prova · Automatico il giovedì alle 09:00
      @elseif($scheduleEnabled && $testRecipients !== [])
        Solo prova · Richiede approvazione
      @else
        Disattivato
      @endif
    </div>
  </div>

</div>

{{-- Oggetto email --}}
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:1rem;margin-bottom:1.5rem;">
  <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:#6b7280;margin-bottom:.4rem;">
    Oggetto email
  </div>
  <div style="font-size:1rem;font-weight:700;color:#111827;">
    🧪 Kairus — I migliori articoli della settimana
  </div>
</div>

{{-- Checklist --}}
<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:1rem;margin-bottom:1.5rem;color:#92400e;">
  <strong style="display:block;margin-bottom:.5rem;">Checklist prima dell’invio</strong>
  <ul style="margin-left:1.2rem;line-height:1.7;font-size:.85rem;">
    <li>Verifica titoli e sommari</li>
    <li>Controlla immagini e cover</li>
    <li>Assicurati che gli articoli siano pubblicati</li>
    <li>Invia solo agli iscritti confermati</li>
  </ul>
</div>

{{-- Anteprima email --}}
<div style="max-width:620px;margin:0 auto;background:#fff;border-radius:12px;
            box-shadow:0 4px 24px rgba(0,0,0,.1);overflow:hidden;">

  {{-- Header --}}
  <div style="background:linear-gradient(135deg,#0d9488,#0f766e);padding:2rem;text-align:center;">
    <div style="font-size:1.8rem;font-weight:900;color:#fff;margin-bottom:.25rem;">Kairus.</div>
    <div style="color:rgba(255,255,255,.8);font-size:.82rem;">La scienza spiegata come si deve</div>
  </div>

  <div style="padding:1.5rem;">
    <h2 style="font-size:1.1rem;color:#111827;margin-bottom:.5rem;font-weight:700;">
      🧪 I migliori articoli — settimana {{ now()->weekOfYear }}/{{ now()->year }}
    </h2>

    <p style="font-size:.875rem;color:#6b7280;font-style:italic;border-left:3px solid #0d9488;
              padding-left:1rem;margin-bottom:1.5rem;line-height:1.7;">
      Abbiamo selezionato per te gli articoli più interessanti della settimana. Scopri cosa sta succedendo nel mondo della scienza.
    </p>

    {{-- Articoli --}}
    @foreach($articles as $i => $art)
    <div style="border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;margin-bottom:1rem;">

      <div style="background:#f5f5f4;height:120px;display:flex;align-items:center;justify-content:center;">
        @if($art->cover_image)
          <img src="{{ asset('assets/img/'.$art->cover_image) }}"
               style="width:100%;height:100%;object-fit:cover;">
        @else
          <span style="font-size:2rem;opacity:.3;">🖼</span>
        @endif
      </div>

      <div style="padding:1rem 1.25rem;">

        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.4rem;">
          <span style="font-size:.65rem;font-weight:700;
                       color:{{ $i < 3 ? '#f97316' : '#0d9488' }};
                       text-transform:uppercase;">
            {{ match ($art->selection_reason) { 'weekly_views' => 'Più letto negli ultimi 7 giorni', 'lifetime_fallback' => 'Più letto storico', default => 'Recente' } }}
          </span>
        </div>

        <div style="font-size:.95rem;font-weight:700;color:#111827;margin-bottom:.4rem;">
          {{ $art->title }}
        </div>

        <div style="font-size:.82rem;color:#6b7280;margin-bottom:.85rem;">
          {{ Str::limit($art->excerpt, 140) }}
        </div>

<a href="{{ route('articolo', $art->slug) }}" target="_blank"
   style="display:inline-block;background:#0d9488;color:#fff;
          padding:.4rem 1rem;border-radius:6px;font-size:.8rem;
          text-decoration:none;font-weight:600;">
  Leggi →
</a>

      </div>
    </div>
    @endforeach

    {{-- CTA --}}
    <div style="text-align:center;margin:1.5rem 0;padding:1.5rem;
                background:#f0fdfa;border-radius:10px;">
      <p style="font-size:.875rem;color:#0f766e;margin-bottom:.75rem;font-weight:600;">
        Vuoi leggere altri articoli?
      </p>
      <span style="background:#0d9488;color:#fff;padding:.6rem 1.5rem;border-radius:8px;font-weight:700;">
        Vai su Kairus →
      </span>
    </div>

    {{-- Footer --}}
    <div style="border-top:1px solid #e5e7eb;padding-top:1rem;text-align:center;">
      <p style="color:#9ca3af;font-size:.72rem;">
        Hai ricevuto questa email perché sei iscritto a Kairus.<br>
        Disiscriviti quando vuoi.
      </p>
    </div>

  </div>
</div>

@endsection
