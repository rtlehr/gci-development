<?php

namespace App\Console\Commands;

use App\Support\Positions\PositionModuleReadinessAudit;
use Illuminate\Console\Command;

/** Print the supported deployment boundary without changing configuration or data. */
final class InsitePositionsReadiness extends Command
{
    protected $signature = 'insite:positions:readiness';

    protected $description = 'Read-only Positions release readiness and remaining manual acceptance checks';

    public function handle(PositionModuleReadinessAudit $audit): int
    {
        $result = $audit->inspectConfigured();
        $this->line('Positions configuration: '.$result['configuration']);
        $this->line('Configuration inventory: '.($result['supported'] ? 'SUPPORTED WITH CONDITIONS' : 'BLOCKED'));

        foreach ($result['blockers'] as $blocker) {
            $this->error('BLOCKER: '.$blocker);
        }
        foreach ($result['warnings'] as $warning) {
            $this->warn('LIMITATION: '.$warning);
        }
        $this->line('Manual acceptance checks still required:');
        foreach ($result['manual_checks'] as $check) {
            $this->line(' - '.$check);
        }

        return $result['supported'] ? self::SUCCESS : self::FAILURE;
    }
}
