<?php

namespace App\Http\Controllers;

/**
 * Cantiere 93 (programma "100 cantieri Kairus"). La pagina "Articoli
 * salvati" non ha nulla da leggere dal server: i dati vivono solo nel
 * localStorage del visitatore (partials/saved-articles-script.blade.php).
 * Il controller esiste solo per servire la shell HTML statica che quello
 * script popola al caricamento — nessuna query, nessun dato per utente.
 */
class SavedArticlesController extends Controller
{
    public function index()
    {
        return view('articoli-salvati');
    }
}
