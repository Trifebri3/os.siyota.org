<?php

namespace App\Http\Controllers\Roles;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

abstract class BaseRoleWorkspaceController extends Controller
{
    abstract protected function roleFolder(): string;

    /**
     * Re-render an Inertia Response into this role's isolated frontend view file
     * under `resources/js/roles/{roleFolder}/{pageName}.tsx`.
     */
    protected function renderRoleView(Response $baseResponse, string $pageName): Response
    {
        $reflection = new \ReflectionClass($baseResponse);
        $propsProp = $reflection->getProperty('props');
        $propsProp->setAccessible(true);

        /** @var array<string, mixed> $props */
        $props = $propsProp->getValue($baseResponse);

        return Inertia::render("roles/{$this->roleFolder()}/{$pageName}", $props);
    }
}
