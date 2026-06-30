<?php

namespace Tests\Unit\Services;

use App\Services\Locale\LocaleService;
use App\Services\Locale\handler\RequestLocaleHandler;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\App;
use Mockery;
use Tests\TestCase;

class LocaleServiceTest extends TestCase
{
    public function test_localize_request_delegates_to_handler()
    {
        $handler = Mockery::mock(RequestLocaleHandler::class);
        $handler->shouldReceive('handle')->once()->andReturnNull();

        $service = new LocaleService($handler);
        $request = Request::create('/en/test', 'GET');

        $service->LocalizeRequest($request);

        $this->assertTrue(true); // Verify no exception thrown
    }

    public function test_localize_request_with_valid_locale_sets_app_locale()
    {
        $handler = new RequestLocaleHandler();
        $service = new LocaleService($handler);

        $request = Request::create('/ru/test', 'GET');
        $route = new Route('GET', '{locale}/test', function () {});
        $route->bind($request);
        $route->setParameter('locale', 'ru');
        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $service->LocalizeRequest($request);

        $this->assertEquals('ru', App::getLocale());
    }

    public function test_localize_request_with_english_locale()
    {
        $handler = new RequestLocaleHandler();
        $service = new LocaleService($handler);

        $request = Request::create('/en/page', 'GET');
        $route = new Route('GET', '{locale}/page', function () {});
        $route->bind($request);
        $route->setParameter('locale', 'en');
        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $service->LocalizeRequest($request);

        $this->assertEquals('en', App::getLocale());
    }

    public function test_localize_request_with_armenian_locale()
    {
        $handler = new RequestLocaleHandler();
        $service = new LocaleService($handler);

        $request = Request::create('/hy/page', 'GET');
        $route = new Route('GET', '{locale}/page', function () {});
        $route->bind($request);
        $route->setParameter('locale', 'hy');
        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $service->LocalizeRequest($request);

        $this->assertEquals('hy', App::getLocale());
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
