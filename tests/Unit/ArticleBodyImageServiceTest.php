<?php

namespace Tests\Unit;

use App\Models\Media;
use App\Models\User;
use App\Services\ArticleBodyImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTestImages;
use Tests\Concerns\UsesIsolatedPublicPath;
use Tests\TestCase;

class ArticleBodyImageServiceTest extends TestCase
{
    use InteractsWithTestImages;
    use RefreshDatabase;
    use UsesIsolatedPublicPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIsolatedPublicPath();
    }

    protected function tearDown(): void
    {
        $this->tearDownIsolatedPublicPath();
        $this->tearDownTestImages();
        parent::tearDown();
    }

    private function service(): ArticleBodyImageService
    {
        return new ArticleBodyImageService;
    }

    /** Scrive un file immagine reale in assets/img/{diskName} (isolato per-test). */
    private function placeLocalImage(string $diskName, int $width, int $height): void
    {
        $file = $this->makeSolidImageUpload(basename($diskName), $width, $height);
        $target = public_path('assets/img/'.$diskName);
        @mkdir(dirname($target), 0775, true);
        rename($file->getPathname(), $target);
    }

    public function test_an_image_without_a_loading_attribute_gets_lazy_loading_and_async_decoding(): void
    {
        $result = $this->service()->applyLazyLoading('<img src="/a.jpg" alt="Una foto">');

        $this->assertStringContainsString('loading="lazy"', $result);
        $this->assertStringContainsString('decoding="async"', $result);
    }

    public function test_an_image_that_already_declares_loading_is_left_untouched(): void
    {
        $result = $this->service()->applyLazyLoading('<img src="/a.jpg" alt="Una foto" loading="eager">');

        $this->assertStringContainsString('loading="eager"', $result);
        $this->assertStringNotContainsString('loading="lazy"', $result);
    }

    public function test_an_image_that_already_declares_decoding_is_left_untouched(): void
    {
        $result = $this->service()->applyLazyLoading('<img src="/a.jpg" alt="Una foto" decoding="sync">');

        $this->assertStringContainsString('decoding="sync"', $result);
        $this->assertStringNotContainsString('decoding="async"', $result);
    }

    public function test_multiple_images_are_all_updated(): void
    {
        $result = $this->service()->applyLazyLoading('<p>Testo.</p><img src="/a.jpg" alt="A"><p>Altro.</p><img src="/b.jpg" alt="B">');

        $this->assertSame(2, substr_count($result, 'loading="lazy"'));
    }

    public function test_html_without_images_is_returned_unchanged(): void
    {
        $html = '<p>Solo testo, nessuna immagine.</p>';

        $this->assertSame($html, $this->service()->applyLazyLoading($html));
    }

    public function test_empty_html_is_returned_unchanged(): void
    {
        $this->assertSame('', $this->service()->applyLazyLoading(''));
    }

    public function test_non_image_content_and_text_are_preserved(): void
    {
        $result = $this->service()->applyLazyLoading('<h2>Titolo</h2><p>Testo con <strong>enfasi</strong>.</p><img src="/a.jpg" alt="A">');

        $this->assertStringContainsString('<h2>Titolo</h2>', $result);
        $this->assertStringContainsString('<strong>enfasi</strong>', $result);
    }

    /**
     * Trovato in review (Codex): un tag di chiusura senza apertura nel
     * corpo salvato (tollerato dai browser, quindi realisticamente
     * presente in articoli esistenti) veniva interpretato dal parser come
     * chiusura anticipata del wrapper sintetico usato internamente — tutto
     * cio' che seguiva, testo e immagini, spariva dal rendering. Deve
     * restituire l'HTML originale invariato piuttosto che troncare
     * l'articolo.
     */
    public function test_an_unmatched_closing_tag_never_truncates_the_article(): void
    {
        $html = '<p>Prima parte.</p></div><p>Seconda parte con <img src="/a.jpg" alt="A"></p>';

        $result = $this->service()->applyLazyLoading($html);

        $this->assertSame($html, $result);
        $this->assertStringContainsString('Seconda parte', $result);
    }

    // ---- S2-B: width/height intrinseci per immagini locali del corpo ----

    public function test_a_valid_local_image_without_width_or_height_gets_its_real_intrinsic_dimensions(): void
    {
        $this->placeLocalImage('articles/covers/inline-body.jpg', 1600, 900);

        $result = $this->service()->applyLazyLoading('<img src="/assets/img/articles/covers/inline-body.jpg" alt="Foto">');

        $this->assertStringContainsString('width="1600"', $result);
        $this->assertStringContainsString('height="900"', $result);
    }

    public function test_a_local_image_reached_via_an_absolute_same_origin_url_also_gets_dimensions(): void
    {
        $this->placeLocalImage('articles/covers/absolute-url.jpg', 1200, 800);
        $appUrl = rtrim((string) config('app.url'), '/');

        $result = $this->service()->applyLazyLoading('<img src="'.$appUrl.'/assets/img/articles/covers/absolute-url.jpg" alt="Foto">');

        $this->assertStringContainsString('width="1200"', $result);
        $this->assertStringContainsString('height="800"', $result);
    }

    public function test_an_image_that_already_declares_width_or_height_is_never_touched(): void
    {
        $this->placeLocalImage('articles/covers/already-sized.jpg', 1600, 900);

        $withWidth = $this->service()->applyLazyLoading(
            '<img src="/assets/img/articles/covers/already-sized.jpg" alt="Foto" width="42">'
        );
        $this->assertStringContainsString('width="42"', $withWidth);
        $this->assertStringNotContainsString('height="900"', $withWidth);

        $withHeight = $this->service()->applyLazyLoading(
            '<img src="/assets/img/articles/covers/already-sized.jpg" alt="Foto" height="42">'
        );
        $this->assertStringContainsString('height="42"', $withHeight);
        $this->assertStringNotContainsString('width="1600"', $withHeight);
    }

    public function test_preexisting_inline_style_and_other_attributes_are_preserved_alongside_added_dimensions(): void
    {
        $this->placeLocalImage('articles/covers/styled.jpg', 640, 480);

        $result = $this->service()->applyLazyLoading(
            '<img src="/assets/img/articles/covers/styled.jpg" alt="Foto" class="figure" style="border-radius:8px">'
        );

        $this->assertStringContainsString('class="figure"', $result);
        $this->assertStringContainsString('style="border-radius:8px"', $result);
        $this->assertStringContainsString('width="640"', $result);
        $this->assertStringContainsString('height="480"', $result);
    }

    public function test_an_external_image_is_never_fetched_and_never_gets_dimensions(): void
    {
        $result = $this->service()->applyLazyLoading('<img src="https://esempio-esterno.test/foto.jpg" alt="Foto">');

        $this->assertStringNotContainsString('width=', $result);
        $this->assertStringNotContainsString('height=', $result);
        $this->assertStringContainsString('loading="lazy"', $result);
    }

    public function test_an_image_with_a_different_host_even_with_a_local_looking_path_is_treated_as_external(): void
    {
        $this->placeLocalImage('articles/covers/lookalike.jpg', 900, 600);

        $result = $this->service()->applyLazyLoading(
            '<img src="https://un-altro-sito.test/assets/img/articles/covers/lookalike.jpg" alt="Foto">'
        );

        $this->assertStringNotContainsString('width=', $result);
        $this->assertStringNotContainsString('height=', $result);
    }

    public function test_an_image_with_no_src_attribute_is_left_without_dimensions(): void
    {
        $result = $this->service()->applyLazyLoading('<img alt="Foto senza src">');

        $this->assertStringNotContainsString('width=', $result);
        $this->assertStringNotContainsString('height=', $result);
        $this->assertStringContainsString('loading="lazy"', $result);
    }

    public function test_a_local_path_pointing_to_a_file_that_does_not_exist_is_left_without_dimensions(): void
    {
        $result = $this->service()->applyLazyLoading(
            '<img src="/assets/img/articles/covers/non-esiste-davvero.jpg" alt="Foto">'
        );

        $this->assertStringNotContainsString('width=', $result);
        $this->assertStringNotContainsString('height=', $result);
        $this->assertStringContainsString('loading="lazy"', $result);
    }

    public function test_a_path_outside_the_local_media_root_is_never_treated_as_local(): void
    {
        // "/storage/..." e' una radice diversa (vedi audit PR #247 su
        // author->photo): non deve mai essere trattata come locale da
        // questo servizio, che riconosce solo /assets/img/.
        $result = $this->service()->applyLazyLoading('<img src="/storage/avatars/foto.jpg" alt="Foto">');

        $this->assertStringNotContainsString('width=', $result);
        $this->assertStringNotContainsString('height=', $result);
    }

    public function test_a_path_traversal_attempt_is_never_resolved(): void
    {
        $result = $this->service()->applyLazyLoading(
            '<img src="/assets/img/../../.env" alt="Foto">'
        );

        $this->assertStringNotContainsString('width=', $result);
        $this->assertStringNotContainsString('height=', $result);
    }

    public function test_multiple_images_each_get_their_own_correct_dimensions_when_resolvable(): void
    {
        $this->placeLocalImage('articles/covers/multi-a.jpg', 400, 300);
        $this->placeLocalImage('articles/covers/multi-b.jpg', 800, 200);

        $result = $this->service()->applyLazyLoading(
            '<img src="/assets/img/articles/covers/multi-a.jpg" alt="A">'
            .'<img src="https://esempio-esterno.test/b.jpg" alt="B">'
            .'<img src="/assets/img/articles/covers/multi-b.jpg" alt="C">'
        );

        $this->assertStringContainsString('width="400"', $result);
        $this->assertStringContainsString('height="300"', $result);
        $this->assertStringContainsString('width="800"', $result);
        $this->assertStringContainsString('height="200"', $result);
        $this->assertSame(2, substr_count($result, 'width='));
    }

    // ---- Cantiere 97 (100 cantieri Kairus): applyMediaAttribution() ----

    private function mediaWithCredit(string $diskName, ?string $credit = 'Foto di Prova', ?string $license = null): Media
    {
        return Media::create([
            'user_id' => User::factory()->create()->id,
            'filename' => basename($diskName),
            'disk_name' => $diskName,
            'mime_type' => 'image/jpeg',
            'size' => 1234,
            'credit' => $credit,
            'license' => $license,
        ]);
    }

    public function test_an_image_matching_a_media_record_with_credit_is_wrapped_with_its_credit(): void
    {
        $this->mediaWithCredit('articles/covers/attributed.jpg', 'Mario Rossi');

        $result = $this->service()->applyMediaAttribution(
            '<img src="/assets/img/articles/covers/attributed.jpg" alt="Foto">'
        );

        $this->assertStringContainsString('<figure class="kairus-inline-media">', $result);
        $this->assertStringContainsString('<figcaption class="kairus-inline-media__credit">Credito: Mario Rossi</figcaption>', $result);
        $this->assertStringContainsString('<img src="/assets/img/articles/covers/attributed.jpg" alt="Foto">', $result);
    }

    public function test_the_license_is_appended_to_the_caption_when_present(): void
    {
        $this->mediaWithCredit('articles/covers/licensed.jpg', 'Mario Rossi', 'CC BY 4.0');

        $result = $this->service()->applyMediaAttribution(
            '<img src="/assets/img/articles/covers/licensed.jpg" alt="Foto">'
        );

        $this->assertStringContainsString('Credito: Mario Rossi · Licenza: CC BY 4.0', $result);
    }

    public function test_an_image_matching_a_media_record_without_credit_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/no-credit.jpg', credit: null);

        $html = '<img src="/assets/img/articles/covers/no-credit.jpg" alt="Foto">';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
        $this->assertStringNotContainsString('kairus-inline-media', $result);
    }

    public function test_an_image_matching_a_media_record_with_a_blank_credit_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/blank-credit.jpg', credit: '');

        $html = '<img src="/assets/img/articles/covers/blank-credit.jpg" alt="Foto">';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
    }

    public function test_a_local_image_with_no_matching_media_record_is_never_wrapped(): void
    {
        $html = '<img src="/assets/img/articles/covers/not-in-library.jpg" alt="Foto">';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
    }

    public function test_an_external_image_is_never_looked_up_or_wrapped(): void
    {
        $this->mediaWithCredit('foto.jpg', 'Chiunque');

        $html = '<img src="https://esempio-esterno.test/foto.jpg" alt="Foto">';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
    }

    public function test_only_the_matching_image_among_several_is_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/multi-attributed.jpg', 'Autore Uno');

        $result = $this->service()->applyMediaAttribution(
            '<img src="/assets/img/articles/covers/multi-attributed.jpg" alt="A">'
            .'<img src="/assets/img/articles/covers/multi-plain.jpg" alt="B">'
        );

        $this->assertSame(1, substr_count($result, '<figure class="kairus-inline-media">'));
        $this->assertStringContainsString('Credito: Autore Uno', $result);
        $this->assertStringContainsString('<img src="/assets/img/articles/covers/multi-plain.jpg" alt="B">', $result);
    }

    public function test_html_without_images_is_returned_unchanged_by_media_attribution(): void
    {
        $html = '<p>Solo testo.</p>';

        $this->assertSame($html, $this->service()->applyMediaAttribution($html));
    }

    public function test_empty_html_is_returned_unchanged_by_media_attribution(): void
    {
        $this->assertSame('', $this->service()->applyMediaAttribution(''));
    }

    public function test_credit_and_license_text_are_html_escaped(): void
    {
        $this->mediaWithCredit(
            'articles/covers/escaped.jpg',
            '<script>alert(1)</script>',
            '<b>Non HTML</b>'
        );

        $result = $this->service()->applyMediaAttribution(
            '<img src="/assets/img/articles/covers/escaped.jpg" alt="Foto">'
        );

        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $result);
        $this->assertStringNotContainsString('<b>Non HTML</b>', $result);
    }

    public function test_dimensions_added_by_apply_lazy_loading_survive_a_subsequent_media_attribution_pass(): void
    {
        $this->placeLocalImage('articles/covers/chained.jpg', 640, 480);
        $this->mediaWithCredit('articles/covers/chained.jpg', 'Autore Due');

        $withLazy = $this->service()->applyLazyLoading(
            '<img src="/assets/img/articles/covers/chained.jpg" alt="Foto">'
        );
        $result = $this->service()->applyMediaAttribution($withLazy);

        $this->assertStringContainsString('width="640"', $result);
        $this->assertStringContainsString('height="480"', $result);
        $this->assertStringContainsString('loading="lazy"', $result);
        $this->assertStringContainsString('Credito: Autore Due', $result);
    }

    // ---- Codex P2 (PR #653): <figure> non e' ammesso dentro un genitore
    // "solo fraseggio" (<p>, <span>, <a>, ...) — vedi
    // resolveAttributionInsertionPoint(). ----

    public function test_an_image_alone_in_its_own_paragraph_replaces_the_whole_paragraph_with_the_figure(): void
    {
        // Caso comune: TinyMCE incolla un'immagine isolata nel proprio
        // <p> (nessun altro contenuto significativo). Sostituire l'intero
        // <p> con la figure e' sicuro: il figure resta comunque a un
        // livello di blocco valido, mai <p><figure>.
        $this->mediaWithCredit('articles/covers/solo-in-paragraph.jpg', 'Autore Solo');

        $result = $this->service()->applyMediaAttribution(
            '<p><img src="/assets/img/articles/covers/solo-in-paragraph.jpg" alt="Foto"></p>'
        );

        $this->assertStringNotContainsString('<p><figure', $result);
        $this->assertStringContainsString('<figure class="kairus-inline-media">', $result);
        $this->assertStringContainsString('Credito: Autore Solo', $result);
    }

    /**
     * Trovato da Codex (P2): quando l'immagine condivide il proprio <p>
     * con altro testo, sostituire SOLO l'<img> con un <figure> produce
     * <p>testo<figure>...</figure>altro</p> — HTML non valido (<figure>
     * e' flow content, <p> ammette solo fraseggio). Il browser
     * chiuderebbe anticipatamente il <p> prima del figure, spostando
     * "altro" FUORI dal paragrafo — un cambiamento di layout visibile su
     * articoli esistenti. Piu' sicuro lasciare l'immagine invariata (il
     * credito va semplicemente perso per quella singola immagine) che
     * rischiare di rompere il rendering del testo circostante.
     */
    public function test_an_image_sharing_a_paragraph_with_other_text_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/shared-paragraph.jpg', 'Autore Condiviso');

        $html = '<p>Testo prima <img src="/assets/img/articles/covers/shared-paragraph.jpg" alt="Foto"> testo dopo.</p>';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
        $this->assertStringNotContainsString('kairus-inline-media', $result);
    }

    public function test_an_image_inside_a_link_is_never_wrapped(): void
    {
        // Un'immagine cliccabile (<a><img></a>): avvolgerla romperebbe
        // sia la validita' HTML (<figure> dentro <a>, se <a> e' inline)
        // sia, semanticamente, il link stesso.
        $this->mediaWithCredit('articles/covers/linked.jpg', 'Autore Link');

        $html = '<a href="https://esempio.test/"><img src="/assets/img/articles/covers/linked.jpg" alt="Foto"></a>';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
    }

    public function test_an_image_inside_a_picture_element_is_never_wrapped(): void
    {
        // <picture> impone che i suoi <source> restino fratelli diretti
        // dell'<img>: spostare solo l'<img> in una <figure> li
        // separerebbe, rompendo la selezione responsive del formato.
        $this->mediaWithCredit('articles/covers/picture-source.jpg', 'Autore Picture');

        // <source ... /> auto-chiuso: se scritto senza lo slash finale, il
        // parser HTML di libxml usato da questo servizio non lo riconosce
        // come vuoto e annida l'<img> successivo DENTRO <source> invece
        // che come suo fratello (limite pre-esistente del parser, non
        // specifico di questo fix — comunque nessuna immagine reale in
        // questa codebase usa oggi <picture> nel corpo articolo).
        //
        // Non si confronta il risultato byte-per-byte con l'HTML
        // originale: DOMDocument riserializza <source .../> auto-chiuso
        // come <source ...></source> esplicito (round-trip di
        // serializzazione pre-esistente, indipendente da questo fix) —
        // qui si verifica solo che NESSUN wrapping sia stato applicato.
        $html = '<picture><source srcset="/assets/img/articles/covers/picture-source.webp" type="image/webp" />'
            .'<img src="/assets/img/articles/covers/picture-source.jpg" alt="Foto"></picture>';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertStringNotContainsString('kairus-inline-media', $result);
        $this->assertStringContainsString('<img src="/assets/img/articles/covers/picture-source.jpg" alt="Foto">', $result);
    }

    public function test_an_image_directly_inside_a_generic_block_element_is_still_wrapped_in_place(): void
    {
        // Nessuna regressione sul caso gia' coperto: un genitore che NON
        // e' "solo fraseggio" (qui un <div> generico) resta sicuro da
        // avvolgere sul posto, come nella prima versione dell'implementazione.
        $this->mediaWithCredit('articles/covers/in-div.jpg', 'Autore Div');

        $result = $this->service()->applyMediaAttribution(
            '<div class="wrapper"><img src="/assets/img/articles/covers/in-div.jpg" alt="Foto"></div>'
        );

        $this->assertStringContainsString('<div class="wrapper"><figure class="kairus-inline-media">', $result);
        $this->assertStringContainsString('Credito: Autore Div', $result);
    }

    /**
     * Trovato da Codex (P2, seconda occorrenza): <u> e <s> sono disponibili
     * nella toolbar TinyMCE admin (sottolineato/barrato) ed erano assenti
     * dalla prima versione della lista, basata sui tag "usati oggi" invece
     * che sulla categoria completa "phrasing content" dello standard HTML —
     * un'immagine sottolineata/barrata avrebbe prodotto lo stesso HTML non
     * valido gia' corretto per <p>/<span>/<a>.
     */
    public function test_an_image_inside_underline_or_strikethrough_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/underlined.jpg', 'Autore Sottolineato');
        $this->mediaWithCredit('articles/covers/struck.jpg', 'Autore Barrato');

        $underlineHtml = '<p>Testo <u><img src="/assets/img/articles/covers/underlined.jpg" alt="Foto"></u> testo.</p>';
        $strikeHtml = '<p>Testo <s><img src="/assets/img/articles/covers/struck.jpg" alt="Foto"></s> testo.</p>';

        $this->assertSame($underlineHtml, $this->service()->applyMediaAttribution($underlineHtml));
        $this->assertSame($strikeHtml, $this->service()->applyMediaAttribution($strikeHtml));
    }

    /**
     * <h1>-<h6> non sono "phrasing content" (sono flow content), ma il
     * loro modello di contenuto ammette comunque solo fraseggio come
     * figli — la stessa ragione per cui <p> e' nella lista, non "e'
     * phrasing" ma "accetta solo phrasing".
     */
    public function test_an_image_inside_a_heading_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/in-heading.jpg', 'Autore Titolo');

        $html = '<h2><img src="/assets/img/articles/covers/in-heading.jpg" alt="Foto"></h2>';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
    }

    /**
     * Trovato da Codex (P2, terza occorrenza): il body editor/admin non e'
     * mai sanificato — un tag sconosciuto/personalizzato (qui simulato con
     * un nome inventato, come lo tratterebbe libxml) puo' comparire come
     * genitore immediato dell'immagine pur essendo esso stesso dentro un
     * <p> con altro testo. Una versione precedente del codice considerava
     * "sicuro" qualunque genitore non esplicitamente elencato come "solo
     * fraseggio", fermandosi al primo livello — qui il tag sconosciuto
     * avrebbe superato quel controllo, lasciando che il <figure> finisse
     * comunque, per transitivita', dentro il <p> ancora aperto.
     */
    public function test_an_image_inside_an_unknown_custom_tag_inside_a_paragraph_with_text_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/custom-wrapper.jpg', 'Autore Wrapper');

        $html = '<p>Testo <x-media-inline><img src="/assets/img/articles/covers/custom-wrapper.jpg" alt="Foto"></x-media-inline> testo dopo.</p>';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
    }

    /**
     * Anche quando l'immagine E' l'unico contenuto significativo, un
     * genitore sconosciuto non viene mai promosso (a differenza di <p>/<u>):
     * non c'e' modo di sapere se scartarlo sia sicuro, quindi l'immagine
     * resta invariata piuttosto che assumere che lo sia.
     */
    public function test_an_image_alone_inside_an_unknown_custom_tag_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/custom-alone.jpg', 'Autore Wrapper Solo');

        $html = '<p><x-media-inline><img src="/assets/img/articles/covers/custom-alone.jpg" alt="Foto"></x-media-inline></p>';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
    }

    /**
     * Trovato da Codex (P2, terza occorrenza): PHP trim() rimuove solo
     * whitespace ASCII, mai U+00A0 (lo spazio unificatore prodotto da
     * &nbsp; nell'HTML salvato — comune come padding attorno a
     * un'immagine incollata dall'editor). Senza normalizzazione,
     * un'immagine seguita da un solo &nbsp; veniva considerata "condivide
     * il paragrafo con altro contenuto" e non riceveva mai il credito,
     * anche se quel carattere non e' testo visibile per il lettore.
     */
    public function test_a_lone_non_breaking_space_next_to_the_image_does_not_prevent_wrapping(): void
    {
        $this->mediaWithCredit('articles/covers/nbsp-padding.jpg', 'Autore Nbsp');

        $result = $this->service()->applyMediaAttribution(
            '<p><img src="/assets/img/articles/covers/nbsp-padding.jpg" alt="Foto">&nbsp;</p>'
        );

        $this->assertStringContainsString('<figure class="kairus-inline-media">', $result);
        $this->assertStringContainsString('Credito: Autore Nbsp', $result);
    }

    /**
     * Un &nbsp; non basta a nascondere testo REALE accanto all'immagine:
     * qui c'e' anche altro contenuto visibile, quindi il comportamento
     * resta "non avvolgere" come per qualunque altro testo condiviso.
     */
    public function test_a_non_breaking_space_followed_by_real_text_still_prevents_wrapping(): void
    {
        $this->mediaWithCredit('articles/covers/nbsp-with-text.jpg', 'Autore Nbsp Testo');

        $html = '<p><img src="/assets/img/articles/covers/nbsp-with-text.jpg" alt="Foto">&nbsp;testo vero</p>';
        $result = $this->service()->applyMediaAttribution($html);

        // DOMDocument riserializza &nbsp; come il carattere U+00A0 letterale
        // (round-trip di serializzazione pre-esistente, gia' documentato per
        // <source .../> auto-chiuso — indipendente da questo fix): qui si
        // verifica solo che non sia stato applicato alcun wrapping, non
        // un'uguaglianza byte-per-byte con l'entita' HTML originale.
        $this->assertStringNotContainsString('kairus-inline-media', $result);
        $this->assertStringContainsString('testo vero', $result);
    }

    /**
     * Trovato da Codex (P2, quarta occorrenza): wrapWithAttribution()
     * sostituiva $nodeToReplace (il wrapper promosso, es. <p><span
     * data-x="...">) con la nuova <figure>, ma poi appendeva alla figure
     * solo l'<img> — scartando silenziosamente l'intero wrapper promosso e
     * i suoi attributi (classi, stile, data-*), anche se quel wrapper (un
     * PROMOTABLE_WRAPPER_TAGS) resta perfettamente valido come flow
     * content dentro <figure>. Qui un <span> con un attributo data-*
     * arbitrario deve sopravvivere intatto, annidato dentro la figure.
     */
    public function test_a_promoted_wrapper_keeps_its_own_attributes_inside_the_figure(): void
    {
        $this->mediaWithCredit('articles/covers/wrapper-attrs.jpg', 'Autore Wrapper Attrs');

        $result = $this->service()->applyMediaAttribution(
            '<p><span data-x="conservami" class="evidenziato"><img src="/assets/img/articles/covers/wrapper-attrs.jpg" alt="Foto"></span></p>'
        );

        $this->assertStringContainsString('<figure class="kairus-inline-media">', $result);
        $this->assertStringContainsString('<span data-x="conservami" class="evidenziato">', $result);
        $this->assertStringContainsString('Credito: Autore Wrapper Attrs', $result);
    }

    /**
     * Stessa correzione, caso del <p> promosso direttamente (senza wrapper
     * intermedi): il <p> stesso, non solo l'<img> al suo interno, deve
     * restare annidato dentro la figure — non piu' scartato.
     */
    public function test_a_promoted_paragraph_with_attributes_keeps_them_inside_the_figure(): void
    {
        $this->mediaWithCredit('articles/covers/paragraph-attrs.jpg', 'Autore Paragraph Attrs');

        $result = $this->service()->applyMediaAttribution(
            '<p class="centrato"><img src="/assets/img/articles/covers/paragraph-attrs.jpg" alt="Foto"></p>'
        );

        $this->assertStringContainsString('<figure class="kairus-inline-media"><p class="centrato">', $result);
        $this->assertStringContainsString('Credito: Autore Paragraph Attrs', $result);
    }

    /**
     * Trovato da Codex (P2, quinta occorrenza): preservare il <p> promosso
     * dentro la figure (fix precedente) espone quel <p> a
     * .article-premium__body p (public-premium.css: margin:1.4rem 0,
     * line-height:2) — un vuoto visibile tra immagine e didascalia che
     * vanifica il raggruppamento figure+figcaption. La regola CSS dedicata
     * (.kairus-article-body .kairus-inline-media > p) deve avere
     * specificita' sufficiente per azzerarlo indipendentemente dall'ordine
     * di caricamento dei fogli di stile.
     */
    public function test_editorial_css_resets_spacing_on_a_promoted_paragraph_wrapper(): void
    {
        // base_path(), non public_path(): questa classe usa
        // UsesIsolatedPublicPath, che sovrascrive path.public con una
        // directory temporanea priva degli asset CSS reali del progetto.
        $css = file_get_contents(base_path('public/css/editorial-system.css'));

        $this->assertMatchesRegularExpression(
            '/\.kairus-article-body \.kairus-inline-media > p\s*\{[^}]*margin:\s*0;[^}]*\}/s',
            $css
        );
    }

    /**
     * Trovato da Codex (P2, quindicesima occorrenza): la regola sopra (due
     * classi, un elemento nel selettore) perde contro
     * html.kairus-study-mode .kairus-article-body p (due classi, DUE
     * elementi: html + p) piu' avanti nello stesso file — a parita' di
     * classi vince chi ha piu' elementi nel selettore, non l'ordine di
     * dichiarazione. Con la modalita' studio attiva, quella regola riapriva
     * il vuoto tra immagine e didascalia e imponeva un max-width che
     * poteva restringere l'immagine sotto la larghezza della figure.
     */
    public function test_editorial_css_resets_spacing_on_the_paragraph_wrapper_in_study_mode_too(): void
    {
        $css = file_get_contents(base_path('public/css/editorial-system.css'));

        $this->assertMatchesRegularExpression(
            '/html\.kairus-study-mode \.kairus-article-body \.kairus-inline-media > p\s*\{[^}]*margin:\s*0;[^}]*line-height:\s*0;[^}]*max-width:\s*none;[^}]*\}/s',
            $css
        );
    }

    /**
     * Trovato da Codex (P2, sesta occorrenza): un'immagine gia' dentro un
     * <figure> esistente (con la propria <figcaption> originale,
     * tipicamente incollata cosi' dall'editor) veniva trattata come un
     * contenitore generico — annidando una SECONDA <figure>
     * (kairus-inline-media) dentro la prima, raddoppiando margine e
     * didascalia. Nessuna promozione ne' inserimento in questo caso:
     * l'HTML resta invariato, il credito va perso per quella singola
     * immagine piuttosto che produrre due <figure> annidate.
     */
    public function test_an_image_already_inside_an_existing_figure_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/existing-figure.jpg', 'Autore Figure Esistente');

        $html = '<figure><img src="/assets/img/articles/covers/existing-figure.jpg" alt="Foto"><figcaption>Didascalia originale</figcaption></figure>';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
        $this->assertStringNotContainsString('kairus-inline-media', $result);
    }

    /**
     * Trovato da Codex (P2, settima occorrenza): il controllo del round
     * precedente ferma la risalita al primo <figure> DIRETTO, ma si ferma
     * anche al primo contenitore allowlisted qualunque (qui un <div>)
     * senza mai controllare se QUEL contenitore vive a sua volta dentro un
     * <figure> piu' esterno — producendo comunque una figure annidata.
     */
    public function test_an_image_inside_a_container_nested_in_an_existing_figure_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/nested-in-figure.jpg', 'Autore Nidificato');

        $html = '<figure><div><img src="/assets/img/articles/covers/nested-in-figure.jpg" alt="Foto"></div><figcaption>Didascalia originale</figcaption></figure>';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
        $this->assertStringNotContainsString('kairus-inline-media', $result);
    }

    /**
     * Stessa correzione, caso dell'immagine il cui genitore immediato e'
     * <figcaption> (anch'esso allowlisted come contenitore sicuro): il suo
     * genitore e', per semantica HTML, quasi sempre un <figure>.
     */
    public function test_an_image_inside_a_figcaption_of_an_existing_figure_is_never_wrapped(): void
    {
        $this->mediaWithCredit('articles/covers/in-figcaption.jpg', 'Autore Figcaption');

        $html = '<figure><figcaption>Prima <img src="/assets/img/articles/covers/in-figcaption.jpg" alt="Foto"> dopo</figcaption></figure>';
        $result = $this->service()->applyMediaAttribution($html);

        $this->assertSame($html, $result);
        $this->assertStringNotContainsString('kairus-inline-media', $result);
    }
}
