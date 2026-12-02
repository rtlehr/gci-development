<?php

use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleDependencyResolver;
use App\Core\Modules\ModuleFrontend;
use App\Core\Modules\ModuleFrontendAssets;
use App\Services\CurrentUserContext;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function () {
    $this->assetRoot = storage_path('framework/testing/module-assets-'.uniqid());
    $this->assetModule = $this->assetRoot.'/frontend-proof';
    File::ensureDirectoryExists($this->assetModule.'/frontend-dist/1.0.0');
    File::copy(base_path('tests/Fixtures/module-frontend/frontend-proof/module.json'), $this->assetModule.'/module.json');
    File::put($this->assetModule.'/frontend-dist/1.0.0/Index.js', 'export default {};');
    File::put($this->assetModule.'/frontend-dist/1.0.0/Index.css', '.proof {}');
    $this->assetCatalog = new ModuleCatalog($this->assetRoot);
    $this->assetContext = Mockery::mock(CurrentUserContext::class);
    $this->assetContext->shouldReceive('user')->andReturn(new User);
    $this->assetContext->shouldReceive('permissions')->andReturn(['access_portal', 'frontend-proof.view']);
    $this->assetService = new ModuleFrontendAssets($this->assetCatalog, new ModuleFrontend($this->assetCatalog, new ModuleDependencyResolver($this->assetCatalog, ['frontend-proof'])), $this->assetContext);
});

afterEach(function () { File::deleteDirectory($this->assetRoot); });

it('serves declared javascript and stylesheet with correct content types', function () {
    $js = $this->assetService->asset('frontend-proof', '1.0.0', 'Index', 'js');
    expect($js->headers->get('Content-Type'))->toContain('text/javascript')
        ->and($js->headers->get('Cache-Control'))->toContain('no-store')
        ->and($js->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($js->getFile()->getFilename())->toBe('Index.js');
    expect($this->assetService->asset('frontend-proof', '1.0.0', 'Index', 'css')->headers->get('Content-Type'))->toContain('text/css');
});

it('rejects wrong versions, undeclared pages and arbitrary extensions', function () {
    foreach ([['2.0.0', 'Index', 'js'], ['1.0.0', 'Missing', 'js'], ['1.0.0', 'Index', 'php']] as [$version, $page, $extension]) {
        expect(fn () => $this->assetService->asset('frontend-proof', $version, $page, $extension))->toThrow(NotFoundHttpException::class);
    }
});

it('rejects inactive module assets', function () {
    $inactive = new ModuleFrontendAssets($this->assetCatalog, new ModuleFrontend($this->assetCatalog, new ModuleDependencyResolver($this->assetCatalog, [])), $this->assetContext);
    expect(fn () => $inactive->asset('frontend-proof', '1.0.0', 'Index', 'js'))->toThrow(NotFoundHttpException::class);
});

it('rejects module assets without the declared permission', function () {
    $context = Mockery::mock(CurrentUserContext::class);
    $context->shouldReceive('user')->andReturn(new User);
    $context->shouldReceive('permissions')->andReturn(['access_portal']);
    $service = new ModuleFrontendAssets($this->assetCatalog, new ModuleFrontend($this->assetCatalog, new ModuleDependencyResolver($this->assetCatalog, ['frontend-proof'])), $context);
    expect(fn () => $service->asset('frontend-proof', '1.0.0', 'Index', 'js'))->toThrow(NotFoundHttpException::class);
});

it('requires the compiled page before rendering', function () {
    File::delete($this->assetModule.'/frontend-dist/1.0.0/Index.js');
    expect(fn () => $this->assetService->render('frontend-proof', 'Index'))->toThrow(NotFoundHttpException::class);
});

it('rejects anonymous access to module assets', function () {
    $context = Mockery::mock(CurrentUserContext::class);
    $context->shouldReceive('user')->andReturnNull();
    $context->shouldReceive('permissions')->andReturn([]);
    $service = new ModuleFrontendAssets($this->assetCatalog, new ModuleFrontend($this->assetCatalog, new ModuleDependencyResolver($this->assetCatalog, ['frontend-proof'])), $context);
    expect(fn () => $service->asset('frontend-proof', '1.0.0', 'Index', 'js'))->toThrow(NotFoundHttpException::class);
});

it('rejects incorrectly cased compiled filenames', function () {
    $directory = $this->assetModule.'/frontend-dist/1.0.0';
    File::move($directory.'/Index.js', $directory.'/temporary.js');
    File::move($directory.'/temporary.js', $directory.'/index.js');
    expect(fn () => $this->assetService->asset('frontend-proof', '1.0.0', 'Index', 'js'))->toThrow(NotFoundHttpException::class);
});
