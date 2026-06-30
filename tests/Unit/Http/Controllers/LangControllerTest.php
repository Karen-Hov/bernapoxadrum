<?php

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\LangController;
use Illuminate\Http\Request;
use Tests\TestCase;

class LangControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['config']->set('app.locales', [
            'hy' => 'Armenian',
            'en' => 'English',
            'ru' => 'Russian',
        ]);
    }

    public function test_switch_lang_redirects_with_valid_locale()
    {
        $controller = new LangController();

        $request = Request::create('/lang/ru', 'GET');
        $request->headers->set('referer', 'http://localhost/en/service');

        $response = $controller->switchLang($request, 'ru');

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertStringContainsString('ru', $response->getTargetUrl());
    }

    public function test_switch_lang_replaces_locale_segment()
    {
        $controller = new LangController();

        $request = Request::create('/lang/hy', 'GET');
        $request->headers->set('referer', 'http://localhost/en/contact');

        $response = $controller->switchLang($request, 'hy');

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertStringContainsString('hy', $response->getTargetUrl());
    }

    public function test_switch_to_english()
    {
        $controller = new LangController();

        $request = Request::create('/lang/en', 'GET');
        $request->headers->set('referer', 'http://localhost/ru/service');

        $response = $controller->switchLang($request, 'en');

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertStringContainsString('en', $response->getTargetUrl());
    }

    public function test_switch_lang_with_invalid_locale_redirects_back()
    {
        $controller = new LangController();

        $request = Request::create('/lang/fr', 'GET');
        $request->headers->set('referer', 'http://localhost/en/service');

        $response = $controller->switchLang($request, 'fr');

        $this->assertEquals(302, $response->getStatusCode());
    }

    public function test_switch_lang_preserves_path_segments()
    {
        session()->put('_previous.url', 'http://localhost/en/service/5');

        $controller = new LangController();
        $request = Request::create('/lang/ru', 'GET');

        $response = $controller->switchLang($request, 'ru');

        $this->assertStringContainsString('ru/service/5', $response->getTargetUrl());
    }

    public function test_switch_lang_with_query_parameters()
    {
        session()->put('_previous.url', 'http://localhost/en/service?page=2');

        $controller = new LangController();
        $request = Request::create('/lang/ru', 'GET');

        $response = $controller->switchLang($request, 'ru');

        $this->assertEquals(302, $response->getStatusCode());
        $targetUrl = $response->getTargetUrl();
        $this->assertStringContainsString('ru/service', $targetUrl);
        $this->assertStringContainsString('page=2', $targetUrl);
    }
}
