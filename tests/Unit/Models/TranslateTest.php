<?php

namespace Tests\Unit\Models;

use App\Models\Translate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TranslateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('translate', function ($table) {
            $table->id();
            $table->unsignedBigInteger('page_id')->nullable();
            $table->string('type')->nullable();
            $table->string('code')->nullable();
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->text('content')->nullable();
        });
    }

    public function test_translate_uses_correct_table_name()
    {
        $translate = new Translate();
        $this->assertEquals('translate', $translate->getTable());
    }

    public function test_translate_has_no_timestamps()
    {
        $translate = new Translate();
        $this->assertFalse($translate->timestamps);
    }

    public function test_store_translate_creates_records_for_all_configured_languages()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
            ['name' => 'Russian', 'code' => 'ru'],
            ['name' => 'Armenian', 'code' => 'hy'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'translate' => 'menu',
            'title_en' => 'English Title',
            'title_ru' => 'Russian Title',
            'title_hy' => 'Armenian Title',
            'subtitle_en' => 'Sub EN',
            'subtitle_ru' => 'Sub RU',
            'subtitle_hy' => 'Sub HY',
            'content_en' => 'Content EN',
            'content_ru' => 'Content RU',
            'content_hy' => 'Content HY',
        ]);

        $result = Translate::storeTranslate($request, 1);

        $this->assertTrue($result);
        $this->assertDatabaseCount('translate', 3);

        $this->assertDatabaseHas('translate', [
            'page_id' => 1,
            'type' => 'menu',
            'code' => 'en',
            'title' => 'English Title',
            'subtitle' => 'Sub EN',
            'content' => 'Content EN',
        ]);
        $this->assertDatabaseHas('translate', [
            'page_id' => 1,
            'type' => 'menu',
            'code' => 'ru',
            'title' => 'Russian Title',
            'subtitle' => 'Sub RU',
            'content' => 'Content RU',
        ]);
        $this->assertDatabaseHas('translate', [
            'page_id' => 1,
            'type' => 'menu',
            'code' => 'hy',
            'title' => 'Armenian Title',
            'subtitle' => 'Sub HY',
            'content' => 'Content HY',
        ]);
    }

    public function test_store_translate_handles_nullable_fields()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'translate' => 'service',
            'title_en' => 'Only Title',
        ]);

        $result = Translate::storeTranslate($request, 5);

        $this->assertTrue($result);
        $this->assertDatabaseHas('translate', [
            'page_id' => 5,
            'type' => 'service',
            'code' => 'en',
            'title' => 'Only Title',
            'subtitle' => null,
            'content' => null,
        ]);
    }

    public function test_store_translate_updates_on_put_request()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        // First create
        $createRequest = new \Illuminate\Http\Request();
        $createRequest->merge([
            'translate' => 'category',
            'title_en' => 'Original',
            'subtitle_en' => 'Original Sub',
            'content_en' => 'Original Content',
        ]);

        Translate::storeTranslate($createRequest, 10);

        // Then update (PUT)
        $updateRequest = new \Illuminate\Http\Request();
        $updateRequest->setMethod('PUT');
        $updateRequest->merge([
            'translate' => 'category',
            'title_en' => 'Updated',
            'subtitle_en' => 'Updated Sub',
            'content_en' => 'Updated Content',
        ]);

        $result = Translate::storeTranslate($updateRequest, 10);

        $this->assertTrue($result);
        $this->assertDatabaseCount('translate', 1);
        $this->assertDatabaseHas('translate', [
            'page_id' => 10,
            'type' => 'category',
            'code' => 'en',
            'title' => 'Updated',
            'subtitle' => 'Updated Sub',
            'content' => 'Updated Content',
        ]);
    }

    public function test_store_translate_with_different_types()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $request1 = new \Illuminate\Http\Request();
        $request1->merge([
            'translate' => 'menu',
            'title_en' => 'Menu Item',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        $request2 = new \Illuminate\Http\Request();
        $request2->merge([
            'translate' => 'service',
            'title_en' => 'Service Item',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        Translate::storeTranslate($request1, 1);
        Translate::storeTranslate($request2, 1);

        $this->assertDatabaseCount('translate', 2);
        $this->assertDatabaseHas('translate', ['type' => 'menu', 'title' => 'Menu Item']);
        $this->assertDatabaseHas('translate', ['type' => 'service', 'title' => 'Service Item']);
    }
}
