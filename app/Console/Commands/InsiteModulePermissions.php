<?php

namespace App\Console\Commands;

use App\Core\Modules\ModulePermissionRegistry;
use Illuminate\Console\Command;
use Throwable;

final class InsiteModulePermissions extends Command
{
    protected $signature = 'insite:modules:permissions {module : Trusted local module identifier} {--apply : Register permissions} {--force : Allow production execution after review}';

    protected $description = 'Preview or explicitly register module-owned permissions without granting access';

    public function handle(ModulePermissionRegistry $registry): int
    {
        try {
            $id = (string) $this->argument('module');
            $plan = $registry->preview($id);
            foreach ($plan as $entry) {
                $this->line($entry['action'].': '.$entry['attributes']['name']);
            }
            if (! $this->option('apply')) {
                $this->info('Preview only. No permissions or assignments changed.');
                return self::SUCCESS;
            }
            if (app()->environment('production') && ! $this->option('force')) {
                $this->error('Production registration requires --force after review.');
                return self::FAILURE;
            }
            if (! $this->option('force') && ! $this->confirm('Register these module permissions?', false)) {
                return self::FAILURE;
            }
            $registry->register($id);
            $this->info('Module permissions registered. No access grants changed.');
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Module permission registration failed: '.$exception->getMessage());
            return self::FAILURE;
        }
    }
}
