<?php

namespace App\Providers;

use App\Contracts\Dashboard\WorkforceDashboardProvider;
use App\Contracts\Positions\PositionOperations;
use App\Contracts\Positions\PositionImportLookup;
use App\Contracts\Positions\PositionAssignmentImportLookup;
use App\Services\Positions\LegacyPositionImportLookup;
use App\Services\Positions\LegacyPositionAssignmentImportLookup;
use App\Services\PositionService;
use App\Services\Dashboard\EmptyWorkforceDashboardProvider;
use App\Services\ProjectManagerDashboardService;
use App\Contracts\Encryption\DataEncryptionProvider;
use App\Contracts\Identity\PersonCodeProvider;
use App\Services\CurrentUserContext;
use App\Services\Positions\LegacyPositionsBinding;
use App\Services\Encryption\EncryptionManager;
use InvalidArgumentException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EncryptionManager::class);

        // Existing installations retain legacy service registration until the Positions
        // module is selected. When selected, its provider owns the relationship binding.
        if (! in_array('positions', (array) config('insite_modules.enabled', []), true)) {
            LegacyPositionsBinding::register($this->app);
        }

        // Data Import uses this Core-owned contract; the activated module overrides it.
        // Keep the host implementation available for installations without Positions selected.
        if ((bool) config('insite_modules.legacy_positions_enabled', true)
            && ! in_array('positions', (array) config('insite_modules.enabled', []), true)) {
            $this->app->bind(PositionImportLookup::class, LegacyPositionImportLookup::class);
            $this->app->bind(PositionAssignmentImportLookup::class, LegacyPositionAssignmentImportLookup::class);
        }

        // Transitional fallback while Positions controllers remain in the host.
        // The selected module supplies the independent implementation instead.
        if ((bool) config('insite_modules.legacy_positions_enabled', true)
            && ! in_array('positions', (array) config('insite_modules.enabled', []), true)) {
            $this->app->bind(PositionOperations::class, PositionService::class);
        }

        // The Core dashboard never directly resolves a Positions/Recruitment model service.
        $this->app->bind(WorkforceDashboardProvider::class, function ($app): WorkforceDashboardProvider {
            return (bool) config('insite_modules.legacy_positions_enabled', true)
                ? $app->make(ProjectManagerDashboardService::class)
                : $app->make(EmptyWorkforceDashboardProvider::class);
        });

        $this->app->bind(DataEncryptionProvider::class, function ($app): DataEncryptionProvider {
            return $app->make(EncryptionManager::class)->provider();
        });

        $this->app->bind(PersonCodeProvider::class, function ($app): PersonCodeProvider {
            $driver = (string) config('identity.driver');
            $provider = config("identity.drivers.{$driver}.provider");

            if (! is_string($provider) || ! class_exists($provider)) {
                throw new InvalidArgumentException(
                    "Unsupported IRAD identity driver [{$driver}]."
                );
            }

            $instance = $app->make($provider);

            if (! $instance instanceof PersonCodeProvider) {
                throw new InvalidArgumentException(
                    "Identity provider [{$provider}] must implement ".PersonCodeProvider::class.'.'
                );
            }

            return $instance;
        });

        /*
         * One context instance per request/job lifecycle. Its memoized User,
         * Person, permissions, and payload must never leak across requests.
         */
        $this->app->scoped(CurrentUserContext::class);
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Storage::extend('azure_managed_blob', function ($app, $config) {
            $adapter = new \App\Storage\AzureBlobAdapter($config['account'], $config['container']);
            return new \Illuminate\Filesystem\FilesystemAdapter(
                new \League\Flysystem\Filesystem($adapter), $adapter, $config
            );
        });
        $this->configureExternalUrl();
        $this->configureDefaults();
    }

    /**
     * Keep generated URLs on the externally visible gateway URL while ADFS is active.
     *
     * The authentication gateway terminates HTTPS and proxies to Laravel over a
     * private HTTP hop. APP_URL is therefore the authoritative public URL for URL
     * generation in ADFS mode. Normal development mode remains unaffected.
     */
    protected function configureExternalUrl(): void
    {
        if ((string) config('identity.driver') !== 'adfs') {
            return;
        }

        $appUrl = rtrim((string) config('app.url'), '/');

        if ($appUrl === '' || filter_var($appUrl, FILTER_VALIDATE_URL) === false) {
            return;
        }

        URL::forceRootUrl($appUrl);

        $scheme = parse_url($appUrl, PHP_URL_SCHEME);

        if (is_string($scheme) && $scheme !== '') {
            URL::forceScheme($scheme);
        }
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
