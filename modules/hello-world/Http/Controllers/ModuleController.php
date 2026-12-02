<?php

namespace Insite\Modules\HelloWorld\Http\Controllers;

use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleFrontendAssets;
use App\Core\Modules\ModuleSettings;
use Illuminate\Http\RedirectResponse;
use Insite\Modules\HelloWorld\Http\Requests\UpdateSettingsRequest;
use Insite\Modules\HelloWorld\Services\WelcomeService;
use Inertia\Response;

final class ModuleController
{
    public function index(ModuleFrontendAssets $assets, WelcomeService $welcome, ModuleCatalog $catalog): Response
    {
        return $assets->render('hello-world', 'Index', [
            'title' => $catalog->find('hello-world')['name'],
            'message' => $welcome->message(),
        ]);
    }

    public function settings(ModuleFrontendAssets $assets, ModuleSettings $settings, ModuleCatalog $catalog): Response
    {
        return $assets->render('hello-world', 'Settings', [
            'title' => $catalog->find('hello-world')['name'],
            'message' => $settings->forAdministration('hello-world')['welcome_message']['value'],
            'updateUrl' => route('hello-world.update', [], false),
        ]);
    }

    public function update(UpdateSettingsRequest $request, ModuleSettings $settings): RedirectResponse
    {
        $settings->update('hello-world', $request->validated());

        return redirect()->route('hello-world.settings');
    }
}
