<?php

use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleGenerator;
use App\Core\Modules\ModuleNamespaceLoader;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'insite-generator-'.bin2hex(random_bytes(8));
    mkdir($this->root);
    mkdir($this->root.'/modules');
    $this->catalog = new ModuleCatalog($this->root.'/modules');
    $this->generator = new ModuleGenerator($this->root.'/modules', base_path('stubs/modules/starter'), $this->catalog);
});

afterEach(function () {
    File::deleteDirectory($this->root);
});

it('previews without creating files and preserves quoted labels and Vue interpolation', function () {
    $plan = $this->generator->plan('alpha-kit', 'A "quoted" {{MODULE_ID}}');
    expect($plan['manifest']['name'])->toBe('A "quoted" {{MODULE_ID}}')
        ->and($plan['namespace'])->toBe('Insite\\Modules\\AlphaKit')
        ->and($plan['table'])->toBe('insite_alpha_kit_records')
        ->and($plan['files']['resources/js/pages/Index.vue'])->toContain('{{')
        ->and(scandir($this->root.'/modules'))->toBe(['.', '..']);
});

it('generates two independent modules without loading providers', function () {
    $a = $this->generator->generate('alpha-kit', 'Alpha');
    $b = $this->generator->generate('beta-kit', 'Beta');
    expect($a['table'])->not->toBe($b['table']);
    expect(array_column($this->catalog->all(), 'id'))->toBe(['alpha-kit', 'beta-kit']);
    $roots = ModuleNamespaceLoader::plan($this->catalog->all());
    foreach ([$a, $b] as $plan) {
        expect(is_file(ModuleNamespaceLoader::assertProvider($plan['manifest']['provider'], $roots)))->toBeTrue();
        expect(class_exists($plan['manifest']['provider'], false))->toBeFalse();
        foreach (['Unit/ManifestTest.php', 'Feature/RouteProtectionTest.php'] as $test) {
            $namespace = str_replace('Insite\\Modules\\', 'Tests\\Modules\\', $plan['namespace']);
            expect($plan['files']['tests/'.$test])->toContain('namespace '.$namespace.'\\');
        }
        foreach ($plan['files'] as $relative => $body) {
            expect(file_get_contents($plan['destination'].'/'.$relative))->toBe($body);
        }
    }
});

it('rejects existing destinations without overwriting their contents', function () {
    mkdir($this->root.'/modules/Alpha-Kit');
    file_put_contents($this->root.'/modules/Alpha-Kit/keep.txt', 'keep');
    expect(fn () => $this->generator->generate('alpha-kit', 'Alpha'))->toThrow(InvalidArgumentException::class);
    expect(file_get_contents($this->root.'/modules/Alpha-Kit/keep.txt'))->toBe('keep');
});

it('rejects namespace collisions across distinct identifiers', function () {
    $this->generator->generate('alpha-kit', 'Alpha');
    expect(fn () => $this->generator->plan('alphakit', 'Other'))->toThrow(InvalidArgumentException::class, 'namespace');
});

it('rejects declared table collisions', function () {
    $plan = $this->generator->generate('alpha-kit', 'Alpha');
    $path = $plan['destination'].'/module.json';
    $data = json_decode(file_get_contents($path));
    $data->database->tables = ['INSITE_BETA_KIT_RECORDS'];
    file_put_contents($path, json_encode($data));
    expect(fn () => $this->generator->plan('beta-kit', 'Beta'))->toThrow(InvalidArgumentException::class, 'table');
});

it('rejects unsafe identifiers and invalid display names', function () {
    foreach (['../escape', 'Upper', 'a--b', 'con', 'demo', 'positions', 'frontend-proof', 'frontendproof', str_repeat('a', 50)] as $id) {
        expect(fn () => $this->generator->plan($id, 'Name'))->toThrow(InvalidArgumentException::class);
    }
    foreach (['', str_repeat('x', 112), "bad\nname"] as $name) {
        expect(fn () => $this->generator->plan('alpha-kit', $name))->toThrow(InvalidArgumentException::class);
    }
});

it('rejects malformed templates without publishing a module', function () {
    $template = $this->root.'/broken';
    File::copyDirectory(base_path('stubs/modules/starter'), $template);
    file_put_contents($template.'/module.json.stub', '{broken');
    $generator = new ModuleGenerator($this->root.'/modules', $template, $this->catalog);
    expect(fn () => $generator->generate('alpha-kit', 'Alpha'))->toThrow(InvalidArgumentException::class);
    expect(is_dir($this->root.'/modules/alpha-kit'))->toBeFalse();
});

it('exposes the developer command with a read-only preview', function () {
    $this->artisan('insite:modules:make', ['module' => 'generator-preview-only', '--name' => 'Preview', '--dry-run' => true])
        ->expectsOutput('Preview only. No files written.')
        ->assertSuccessful();
    expect(is_dir(base_path('modules/generator-preview-only')))->toBeFalse();
});
