<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\OwnerRecoveryController;
use App\Http\Controllers\Setup\InitialSetupController;
use App\Models\Person;
use App\Support\AzureTestIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

require __DIR__.'/public.php';
require __DIR__.'/portal.php';

// Independently compiled module assets remain outside the public web root.
Route::get('/module-frontend-assets/{module}/{version}/{page}/{extension}', [\App\Core\Modules\ModuleFrontendAssets::class, 'asset'])
    ->where(['module' => '[a-z][a-z0-9-]*', 'version' => '[0-9]+\.[0-9]+\.[0-9]+', 'page' => '[A-Z][A-Za-z0-9]*', 'extension' => 'js|css'])
    ->middleware('auth')
    ->name('insite.module-frontend.asset');


Route::get('/owner-recovery', [OwnerRecoveryController::class, 'show'])
    ->name('owner-recovery.show');

Route::post('/owner-recovery', [OwnerRecoveryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('owner-recovery.store');

Route::post('/owner-recovery/logout', [OwnerRecoveryController::class, 'destroy'])
    ->middleware('auth')
    ->name('owner-recovery.destroy');

Route::get('/admin', fn () => Inertia::render('Admin/Index'))
    ->name('admin.index')
    ->middleware('permission:view_admin');

Route::get('/admin/component-showcase', fn () => Inertia::render('Admin/ComponentShowcase'))
    ->name('admin.component-showcase')
    ->middleware(['permission:view_admin', 'permission:access_component_showcase']);


Route::middleware('auth')->group(function () {
    Route::get('/setup', [InitialSetupController::class, 'index'])->name('setup.index');
    Route::post('/setup/complete', [InitialSetupController::class, 'complete'])
        ->middleware('throttle:3,1')
        ->name('setup.complete');
});

Route::get('/dashboard', fn () => redirect()->route('portal.dashboard'))
    ->middleware('auth')
    ->name('dashboard');

Route::post('/dev/switch-user', function (Request $request) {
    abort_unless(AzureTestIdentity::switcherAvailable($request), 404);
    abort_unless(config('devuser.enabled') === true, 404);

    $validated = $request->validate([
        'person_code' => ['required', 'string'],
    ]);

    $person = Person::query()
        ->wherePersonCode($validated['person_code'])
        ->whereNotNull('user_id')
        ->first();

    abort_unless($person, 404);

    session([
        'dev_person_code' => $person->person_code,
    ]);

    Auth::loginUsingId($person->user_id);
    $request->session()->regenerate();

    return redirect('/')
        ->with('success', 'Development user switched.');
})->name('dev.switch-user');

Route::post('/dev/clear-user', function (Request $request) {
    abort_unless(AzureTestIdentity::switcherAvailable($request), 404);
    abort_unless(config('devuser.enabled') === true, 404);

    session()->forget('dev_person_code');

    $defaultPersonCode = config('devuser.person_code');

    $person = filled($defaultPersonCode)
        ? Person::query()
            ->wherePersonCode($defaultPersonCode)
            ->whereNotNull('user_id')
            ->first()
        : null;

    if ($person) {
        Auth::loginUsingId($person->user_id);
        $request->session()->regenerate();
    } else {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    return redirect('/')
        ->with('success', 'Development user reset.');
})->name('dev.clear-user');


Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])
    ->middleware('auth')
    ->name('attachments.show');

require __DIR__.'/people.php';
// During the transition, unselected installations retain the host-owned legacy routes.
// When Positions is selected, its module route file owns the same URLs/names.
if (! in_array('positions', (array) config('insite_modules.enabled', []), true)) {
    require __DIR__.'/position.php';
}
require __DIR__.'/PositionAssignments.php';
require __DIR__.'/settings.php';
require __DIR__.'/UserPermissions.php';
require __DIR__.'/Permissions.php';
require __DIR__.'/Roles.php';
require __DIR__.'/Ticket.php';
require __DIR__.'/Candidate.php';
require __DIR__.'/Workflow.php';
require __DIR__.'/page-help.php';
require __DIR__.'/Groups.php';
require __DIR__.'/Organizations.php';
require __DIR__.'/Alerts.php';
require __DIR__.'/Teams.php';
require __DIR__.'/email.php';
require __DIR__.'/jobTitles.php';
require __DIR__.'/site-settings.php';
require __DIR__.'/custom-fields.php';

require __DIR__.'/content-pages.php';

require __DIR__.'/impersonation.php';
require __DIR__.'/user-event-log.php';

require __DIR__.'/data-imports.php';
require __DIR__.'/message-boxes.php';

require __DIR__.'/resumes.php';
