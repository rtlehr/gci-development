<?php

use App\Support\Positions\PositionModuleReadinessAudit;

it('recognizes the selected legacy-enabled installation as conditionally supported', function () {
    $result = app(PositionModuleReadinessAudit::class)->inspect(true, true);

    expect($result['supported'])->toBeTrue()
        ->and($result['blockers'])->toBe([])
        ->and($result['configuration'])->toBe('positions-selected / legacy-enabled')
        ->and($result['manual_checks'])->not->toBeEmpty();
});

it('recognizes unselected legacy-enabled installations as fallback supported', function () {
    $result = app(PositionModuleReadinessAudit::class)->inspect(false, true);

    expect($result['supported'])->toBeTrue()
        ->and($result['configuration'])->toBe('positions-unselected / legacy-enabled');
});

it('blocks selected Positions when the required legacy integration flag is disabled', function () {
    $result = app(PositionModuleReadinessAudit::class)->inspect(true, false);

    expect($result['supported'])->toBeFalse()
        ->and(implode(' ', $result['blockers']))->toContain('legacy_positions_enabled');
});

it('does not claim an untested Core-only configuration is production-ready', function () {
    $result = app(PositionModuleReadinessAudit::class)->inspect(false, false);

    expect($result['supported'])->toBeFalse()
        ->and(implode(' ', $result['blockers']))->toContain('Core-only deployment');
});

it('retains explicit compatibility and migration limitations even for supported modes', function () {
    $result = app(PositionModuleReadinessAudit::class)->inspect(true, true);
    $warnings = implode(' ', $result['warnings']);

    expect($warnings)->toContain('compatibility subclasses')
        ->toContain('migration')
        ->toContain('PositionActivity')
        ->toContain('production rollout');
});

it('runs a read-only configured readiness command', function () {
    config()->set('insite_modules.enabled', ['positions']);
    config()->set('insite_modules.legacy_positions_enabled', true);

    $this->artisan('insite:positions:readiness')
        ->expectsOutputToContain('SUPPORTED WITH CONDITIONS')
        ->expectsOutputToContain('Manual acceptance checks still required:')
        ->assertSuccessful();
});
