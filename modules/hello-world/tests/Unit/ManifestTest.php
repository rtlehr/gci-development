<?php

namespace Tests\Modules\HelloWorld\Unit;

use App\Core\Modules\ModuleManifest;
use PHPUnit\Framework\TestCase;

final class ManifestTest extends TestCase
{
    public function test_manifest_is_valid_and_owned(): void
    {
        $manifest = ModuleManifest::parse(file_get_contents(dirname(__DIR__, 2).'/module.json'));
        self::assertSame('hello-world', $manifest['id']);
        self::assertSame(2, $manifest['manifest_version']);
        self::assertSame([], $manifest['requires']);
    }
}
