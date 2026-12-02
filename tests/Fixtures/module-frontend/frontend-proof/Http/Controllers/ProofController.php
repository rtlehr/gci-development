<?php

namespace Insite\Modules\FrontendProof\Http\Controllers;

use App\Core\Modules\ModuleFrontendAssets;
use Inertia\Response;

final class ProofController
{
    public function index(ModuleFrontendAssets $assets): Response
    {
        return $assets->render('frontend-proof', 'Index', [
            'message' => 'Independent modules are working!',
            'coreUrl' => route('portal.dashboard', [], false),
            'otherUrl' => route('frontend-proof.admin', [], false),
        ]);
    }

    public function admin(ModuleFrontendAssets $assets): Response
    {
        return $assets->render('frontend-proof', 'Admin', [
            'message' => 'Independent admin module page',
            'coreUrl' => route('admin.index', [], false),
            'otherUrl' => route('frontend-proof.index', [], false),
        ]);
    }
}
