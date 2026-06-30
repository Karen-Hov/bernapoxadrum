<?php

namespace Tests\Unit\Http\Middleware;

use App\Http\Middleware\Localize;
use App\Services\Locale\LocaleService;
use App\Services\Locale\handler\RequestLocaleHandler;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\App;
use Mockery;
use Tests\TestCase;

class LocalizeTest extends TestCase
{
    public function test_middleware_calls_locale_service()
    {
        $localeService = Mockery::mock(LocaleService::class);
        $localeService->shouldReceive('LocalizeRequest')->once();

        $middleware = new Localize($localeService);

        $request = Request::create('/en/test', 'GET');
        $next = function ($request) {
            return new Response('OK');
        };

        $response = $middleware->handle($request, $next);

        $this->assertEquals('OK', $response->getContent());
    }

    public function test_middleware_passes_request_to_next()
    {
        $handler = new RequestLocaleHandler();
        $localeService = new LocaleService($handler);
        $middleware = new Localize($localeService);

        $request = Request::create('/en/test', 'GET');
        $route = new Route('GET', '{locale}/test', function () {});
        $route->bind($request);
        $route->setParameter('locale', 'en');
        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $nextCalled = false;
        $next = function ($request) use (&$nextCalled) {
            $nextCalled = true;
            return new Response('passed');
        };

        $response = $middleware->handle($request, $next);

        $this->assertTrue($nextCalled);
        $this->assertEquals('passed', $response->getContent());
    }

    public function test_middleware_sets_locale_before_passing_to_next()
    {
        $handler = new RequestLocaleHandler();
        $localeService = new LocaleService($handler);
        $middleware = new Localize($localeService);

        $request = Request::create('/ru/test', 'GET');
        $route = new Route('GET', '{locale}/test', function () {});
        $route->bind($request);
        $route->setParameter('locale', 'ru');
        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $localeInNext = null;
        $next = function ($request) use (&$localeInNext) {
            $localeInNext = App::getLocale();
            return new Response('done');
        };

        $middleware->handle($request, $next);

        $this->assertEquals('ru', $localeInNext);
    }

    public function test_middleware_aborts_for_invalid_locale()
    {
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);

        $handler = new RequestLocaleHandler();
        $localeService = new LocaleService($handler);
        $middleware = new Localize($localeService);

        $request = Request::create('/invalid/test', 'GET');
        $route = new Route('GET', '{locale}/test', function () {});
        $route->bind($request);
        $route->setParameter('locale', 'invalid');
        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $next = function ($request) {
            return new Response('should not reach');
        };

        $middleware->handle($request, $next);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
