<?php

namespace Insite\Modules\FrontendProof;

use Illuminate\Support\ServiceProvider;

/** Local development fixture only; no production deployment. */
final class FrontendProofServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (! $this->app->environment('local', 'testing')) {
            throw new \LogicException('Frontend Proof is a local/testing fixture only.');
        }
    }
}
