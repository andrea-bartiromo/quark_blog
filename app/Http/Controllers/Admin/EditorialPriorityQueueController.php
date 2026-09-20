<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EditorialOperations\EditorialPriorityQueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Cantiere 90 (programma "100 cantieri Kairus"): "Coda priorità
 * modificabile dall'editor" — si legga il docblock di
 * EditorialPriorityQueueService per il perché di questa pagina rispetto
 * alle due code già esistenti (manutenzione editoriale, inbox interna).
 * Sola lettura per index(): la coda unificata è già calcolata dal
 * servizio, nessuna scrittura implicita al caricamento.
 */
class EditorialPriorityQueueController extends Controller
{
    public function __construct(private readonly EditorialPriorityQueueService $queue) {}

    public function index()
    {
        return view('admin.editorial-priority-queue', [
            'items' => $this->queue->queue(),
        ]);
    }

    public function moveUp(string $type, int $id): RedirectResponse
    {
        $this->assertValidType($type);
        $this->move(fn () => $this->queue->moveUp($type, $id));

        return redirect()->route('admin.editorial-priority-queue');
    }

    public function moveDown(string $type, int $id): RedirectResponse
    {
        $this->assertValidType($type);
        $this->move(fn () => $this->queue->moveDown($type, $id));

        return redirect()->route('admin.editorial-priority-queue');
    }

    private function move(callable $action): void
    {
        try {
            $action();
        } catch (InvalidArgumentException $exception) {
            throw new NotFoundHttpException($exception->getMessage(), $exception);
        }
    }

    private function assertValidType(string $type): void
    {
        $validTypes = [EditorialPriorityQueueService::TYPE_MAINTENANCE, EditorialPriorityQueueService::TYPE_INBOX];

        if (! in_array($type, $validTypes, true)) {
            throw ValidationException::withMessages(['type' => 'Tipo di coda non valido.']);
        }
    }
}
