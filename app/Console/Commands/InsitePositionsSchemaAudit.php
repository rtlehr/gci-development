<?php

namespace App\Console\Commands;

use App\Support\Positions\PositionSchemaOwnershipAudit;
use Illuminate\Console\Command;

/** Inspect ownership without connecting to or modifying the database. */
final class InsitePositionsSchemaAudit extends Command
{
    protected $signature = 'insite:positions:schema-audit';

    protected $description = 'Read-only audit of legacy Positions schema and migration ownership';

    public function handle(PositionSchemaOwnershipAudit $audit): int
    {
        $result = $audit->inspect();
        $this->components->info('Positions schema ownership (read-only; no migrations executed)');
        foreach ($result['tables'] as $table => $details) {
            $this->line(sprintf('%s | %s | %s | %s',
                $table,
                $details['category'],
                $details['migration'],
                $details['exists'] ? 'Core file present' : 'MISSING'
            ));
        }
        $this->line('Positions module migration files: '.count($result['module_migrations']));
        foreach ($result['conflicts'] as $conflict) {
            $this->components->error($conflict);
        }
        if ($result['conflicts'] !== []) {
            return self::FAILURE;
        }
        $this->components->info('No missing legacy migrations or duplicate table-create migrations detected.');
        return self::SUCCESS;
    }
}
