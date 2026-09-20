<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Deploy\ReleaseRegistry;
use Illuminate\View\View;

class ReleaseRegistryController extends Controller
{
    public function __construct(
        private readonly ReleaseRegistry $registry,
    ) {}

    public function index(): View
    {
        $currentRevision = trim((string) @file_get_contents(base_path('REVISION')));

        return view('admin.release-registry.index', [
            'enabled' => $this->registry->isEnabled(),
            'currentRevision' => $currentRevision !== '' ? $currentRevision : null,
            'history' => array_reverse($this->registry->history()),
            'retentionDays' => (int) config('deploy.release_registry_retention_days', 90),
        ]);
    }
}
