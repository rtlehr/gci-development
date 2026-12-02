<?php

namespace App\Console\Commands;

use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleGenerator;
use Illuminate\Console\Command;
use Throwable;

final class InsiteModuleMake extends Command
{
    protected $signature = 'insite:modules:make {module : Lowercase module identifier} {--name= : Display name} {--publisher=Insite : Publisher label} {--dry-run : Preview without writing files}';

    protected $description = 'Generate an inactive local development module from the reusable Starter Kit';

    public function handle(ModuleCatalog $catalog): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('Module generation is restricted to local and testing environments.');
            return self::FAILURE;
        }
        try {
            $generator = new ModuleGenerator(base_path('modules'), base_path('stubs/modules/starter'), $catalog);
            $id = (string) $this->argument('module');
            $name = (string) ($this->option('name') ?? ucwords(str_replace('-', ' ', $id)));
            $publisher = (string) $this->option('publisher');
            $preview = (bool) $this->option('dry-run');
            if (in_array($id, config('insite_modules.enabled', []), true)) {
                $this->error('Remove this identifier from the enabled module configuration before generation.');
                return self::FAILURE;
            }
            $plan = $preview ? $generator->plan($id, $name, $publisher) : $generator->generate($id, $name, $publisher);
            $this->line('Module: '.$plan['name'].' ['.$plan['id'].']');
            $this->line('Namespace: '.$plan['namespace']);
            $this->line('Declared table: '.$plan['table']);
            $this->line('Destination: '.$plan['destination']);
            foreach (array_keys($plan['files']) as $file) {
                $this->line($file);
            }
            $this->info($preview ? 'Preview only. No files written.' : 'Module generated. No activation, migrations or permissions changed.');
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Module generation failed: '.$exception->getMessage());
            return self::FAILURE;
        }
    }
}
