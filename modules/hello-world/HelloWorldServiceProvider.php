<?php

namespace Insite\Modules\HelloWorld;

use Illuminate\Support\ServiceProvider;

final class HelloWorldServiceProvider extends ServiceProvider
{
    // Bind module-owned services here. Core loads routes and runs migrations explicitly.
    public function register(): void {}
}
