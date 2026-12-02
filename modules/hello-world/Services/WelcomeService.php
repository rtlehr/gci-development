<?php

namespace Insite\Modules\HelloWorld\Services;

use App\Core\Modules\ModuleSettings;

final class WelcomeService
{
    public function __construct(private readonly ModuleSettings $settings) {}

    public function message(): string
    {
        return (string) $this->settings->get('hello-world', 'welcome_message');
    }
}
