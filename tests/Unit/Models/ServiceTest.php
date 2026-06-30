<?php

namespace Tests\Unit\Models;

use App\Models\Service;
use App\Models\Translate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('services', function ($table) {
            $table->id();
            $table->string('file', 255)->nullable();
            $table->integer('price')->nullable();
            $table->timestamps();
        });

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

    public function test_service_has_many_translate_relationship()
    {
        $service = new Service();
        $service->price = 100;
        $service->save();

        DB::table('translate')->insert([
            'page_id' => $service->id,
            'type' => 'service',
            'code' => 'en',
            'title' => 'Test Service',
        ]);

        $translates = $service->translate;

        $this->assertCount(1, $translates);
        $this->assertEquals('Test Service', $translates->first()->title);
    }

    public function test_service_translate_filters_by_type_service()
    {
        $service = new Service();
        $service->price = 100;
        $service->save();

        DB::table('translate')->insert([
            'page_id' => $service->id,
            'type' => 'service',
            'code' => 'en',
            'title' => 'Service Title',
        ]);
        DB::table('translate')->insert([
            'page_id' => $service->id,
            'type' => 'menu',
            'code' => 'en',
            'title' => 'Menu Title',
        ]);

        $translates = $service->translate;

        $this->assertCount(1, $translates);
        $this->assertEquals('Service Title', $translates->first()->title);
    }

    public function test_store_service_creates_service_with_translations()
    {
        Storage::fake('public');

        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'price' => 250,
            'translate' => 'service',
            'title_en' => 'Test Service',
            'subtitle_en' => 'Subtitle',
            'content_en' => 'Description',
        ]);

        $service = Service::storeService($request);

        $this->assertNotNull($service->id);
        $this->assertEquals(250, $service->price);
        $this->assertDatabaseHas('translate', [
            'page_id' => $service->id,
            'type' => 'service',
            'code' => 'en',
            'title' => 'Test Service',
        ]);
    }

    public function test_store_service_with_file_upload()
    {
        Storage::fake('public');

        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $file = UploadedFile::fake()->create('service.pdf', 100);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'price' => 300,
            'translate' => 'service',
            'title_en' => 'Service With File',
            'subtitle_en' => null,
            'content_en' => null,
        ]);
        $request->files->set('file', $file);

        $service = Service::storeService($request);

        $this->assertNotNull($service->id);
        $this->assertNotNull($service->file);
        $this->assertEquals(300, $service->price);
    }

    public function test_store_service_without_file()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'price' => 150,
            'translate' => 'service',
            'title_en' => 'No Image Service',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        $service = Service::storeService($request);

        $this->assertNotNull($service->id);
        $this->assertNull($service->file);
        $this->assertEquals(150, $service->price);
    }

    public function test_store_service_with_multiple_languages()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
            ['name' => 'Russian', 'code' => 'ru'],
            ['name' => 'Armenian', 'code' => 'hy'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'price' => 500,
            'translate' => 'service',
            'title_en' => 'English Service',
            'title_ru' => 'Russian Service',
            'title_hy' => 'Armenian Service',
            'subtitle_en' => null,
            'subtitle_ru' => null,
            'subtitle_hy' => null,
            'content_en' => null,
            'content_ru' => null,
            'content_hy' => null,
        ]);

        $service = Service::storeService($request);

        $this->assertDatabaseCount('translate', 3);
        $this->assertDatabaseHas('translate', ['code' => 'en', 'title' => 'English Service']);
        $this->assertDatabaseHas('translate', ['code' => 'ru', 'title' => 'Russian Service']);
        $this->assertDatabaseHas('translate', ['code' => 'hy', 'title' => 'Armenian Service']);
    }
}
