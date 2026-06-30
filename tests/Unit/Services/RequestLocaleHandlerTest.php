<?php

namespace Tests\Unit\Services;

use App\Services\Locale\handler\RequestLocaleHandler;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class RequestLocaleHandlerTest extends TestCase
{
    private RequestLocaleHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new RequestLocaleHandler();
    }

    public function test_handle_sets_locale_for_valid_english_locale()
    {
        $request = $this->createRequestWithLocale('en');

        $this->handler->handle($request);

        $this->assertEquals('en', App::getLocale());
    }

    public function test_handle_sets_locale_for_valid_russian_locale()
    {
        $request = $this->createRequestWithLocale('ru');

        $this->handler->handle($request);

        $this->assertEquals('ru', App::getLocale());
    }

    public function test_handle_sets_locale_for_valid_armenian_locale()
    {
        $request = $this->createRequestWithLocale('hy');

        $this->handler->handle($request);

        $this->assertEquals('hy', App::getLocale());
    }

    public function test_handle_aborts_for_invalid_locale()
    {
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);

        $request = $this->createRequestWithLocale('fr');

        $this->handler->handle($request);
    }

    public function test_handle_aborts_for_empty_locale()
    {
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);

        $request = $this->createRequestWithLocale(null);

        $this->handler->handle($request);
    }

    public function test_handle_removes_locale_parameter_from_route()
    {
        $request = $this->createRequestWithLocale('en');

        $this->handler->handle($request);

        $this->assertNull($request->route('locale'));
    }

    private function createRequestWithLocale(?string $locale): Request
    {
        $request = Request::create("/{$locale}/test", 'GET');
        $route = new Route('GET', '{locale}/test', function () {});
        $route->bind($request);
        $route->setParameter('locale', $locale);
        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        return $request;
    }
}
