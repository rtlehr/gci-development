<?php

namespace App\Http\Middleware;

use App\Models\Alert;
use App\Models\Person;
use App\Services\Auth\OwnerRecoveryService;
use App\Services\CurrentUserContext;
use App\Services\SiteSettingsService;
use App\Services\ContentPageNavigationService;
use App\Support\RoleAbbreviation;
use App\Support\AzureTestIdentity;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly CurrentUserContext $currentUser,
        private readonly SiteSettingsService $siteSettings,
        private readonly ContentPageNavigationService $contentPages,
        private readonly \App\Services\MessageBoxService $messageBoxService,
    ) {
    }

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $this->currentUser->user();

        $devSwitcherAvailable = AzureTestIdentity::switcherAvailable($request);

        $alertCount = 0;
        $recentAlerts = [];

        $alertsEnabledForRequest = $this->siteSettings->get('features.alerts', true) === true
            || $request->is('admin*');

        if ($user && $alertsEnabledForRequest) {
            $unreadAlerts = Alert::query()
                ->where('user_id', $user->id)
                ->whereNull('read_at');

            $alertCount = (clone $unreadAlerts)->count();
            $recentAlerts = $unreadAlerts
                ->latest()
                ->limit(5)
                ->get([
                    'id',
                    'title',
                    'message',
                    'type',
                    'priority',
                    'action_url',
                    'created_at',
                ]);
        }

        return [
            ...parent::share($request),

            'appLabels' => config('app_labels'),

            'siteSettings' => fn () => $this->siteSettings->all(),

            'contentNavigation' => fn () => (
                $this->siteSettings->get('features.content_pages', true) === true
                || $request->is('admin*')
            )
                ? $this->contentPages->forHeader($user !== null, $this->currentUser->permissions())
                : collect(),

            'moduleNavigation' => fn () => app(\App\Core\Modules\ModuleNavigation::class)->forUser(
                $user !== null, $this->currentUser->permissions(),
            ),

            'messageBoxes' => fn () => $this->messageBoxService->forRequest($request, $user, $this->currentUser->permissions()),

            'headerAlerts' => [
                'count' => $alertCount,
                'recent' => $recentAlerts,
            ],

            'auth' => [
                'user' => $this->currentUser->payload(),
            ],

            'impersonation' => [
                'active' => session()->has('impersonator_user_id'),
                'impersonator_user_id' => session('impersonator_user_id'),
                'log_id' => session('impersonation_log_id'),
            ],

            'ownerRecovery' => [
                'active' => session()->has(OwnerRecoveryService::SESSION_KEY),
            ],

            'dev' => [
                'available' => $devSwitcherAvailable,
                'isImpersonating' => $devSwitcherAvailable
                    && session()->has('dev_person_code'),
                'testUsers' => fn () => $devSwitcherAvailable
                    ? Person::query()
                        ->whereNotNull('user_id')
                        ->with(['user.roles:id,name,label'])
                        ->orderBy('last_name')
                        ->orderBy('first_name')
                        ->get([
                            'id',
                            'person_code',
                            'first_name',
                            'last_name',
                            'user_id',
                        ])
                        ->map(function (Person $person): array {
                            $roleAbbreviations = RoleAbbreviation::forRoles(
                                $person->user?->roles ?? [],
                            );

                            return [
                                'id' => $person->id,
                                'person_code' => $person->person_code,
                                'name' => trim($person->first_name.' '.$person->last_name),
                                'user_id' => $person->user_id,
                                'role_abbreviations' => $roleAbbreviations,
                                'role_display' => implode(' | ', $roleAbbreviations),
                            ];
                        })
                    : [],
            ],

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
