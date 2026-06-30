<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Translate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('categories', function ($table) {
            $table->id();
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

    public function test_category_uses_correct_table_name()
    {
        $category = new Category();
        $this->assertEquals('categories', $category->getTable());
    }

    public function test_category_has_many_translate_relationship()
    {
        $category = new Category();
        $category->save();

        DB::table('translate')->insert([
            'page_id' => $category->id,
            'type' => 'category',
            'code' => 'en',
            'title' => 'Test Category',
        ]);

        $translates = $category->translate;

        $this->assertCount(1, $translates);
        $this->assertEquals('Test Category', $translates->first()->title);
    }

    public function test_category_translate_filters_by_type_category()
    {
        $category = new Category();
        $category->save();

        DB::table('translate')->insert([
            'page_id' => $category->id,
            'type' => 'category',
            'code' => 'en',
            'title' => 'Category Title',
        ]);
        DB::table('translate')->insert([
            'page_id' => $category->id,
            'type' => 'menu',
            'code' => 'en',
            'title' => 'Menu Title',
        ]);

        $translates = $category->translate;

        $this->assertCount(1, $translates);
        $this->assertEquals('Category Title', $translates->first()->title);
    }

    public function test_store_category_creates_category_with_translations()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
            ['name' => 'Armenian', 'code' => 'hy'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'translate' => 'category',
            'title_en' => 'English Category',
            'title_hy' => 'Armenian Category',
            'subtitle_en' => 'Sub EN',
            'subtitle_hy' => 'Sub HY',
            'content_en' => 'Content EN',
            'content_hy' => 'Content HY',
        ]);

        $category = Category::storeCategory($request);

        $this->assertNotNull($category->id);
        $this->assertDatabaseHas('translate', [
            'page_id' => $category->id,
            'type' => 'category',
            'code' => 'en',
            'title' => 'English Category',
            'subtitle' => 'Sub EN',
            'content' => 'Content EN',
        ]);
        $this->assertDatabaseHas('translate', [
            'page_id' => $category->id,
            'type' => 'category',
            'code' => 'hy',
            'title' => 'Armenian Category',
        ]);
    }

    public function test_update_category_updates_translations()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'translate' => 'category',
            'title_en' => 'Original',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        $category = Category::storeCategory($request);

        $updateRequest = new \Illuminate\Http\Request();
        $updateRequest->setMethod('PUT');
        $updateRequest->merge([
            'translate' => 'category',
            'title_en' => 'Updated',
            'subtitle_en' => 'New Subtitle',
            'content_en' => null,
        ]);

        Category::updateCategory($updateRequest, $category->id);

        $this->assertDatabaseHas('translate', [
            'page_id' => $category->id,
            'type' => 'category',
            'code' => 'en',
            'title' => 'Updated',
            'subtitle' => 'New Subtitle',
        ]);
    }

    public function test_delete_item_row_removes_category_and_translations()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'translate' => 'category',
            'title_en' => 'To Delete',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        $category = Category::storeCategory($request);
        $categoryId = $category->id;

        $result = Category::deleteItemRow($categoryId);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('categories', ['id' => $categoryId]);
        $this->assertDatabaseMissing('translate', [
            'page_id' => $categoryId,
            'type' => 'category',
        ]);
    }

    public function test_get_categories_returns_categories_with_locale_translations()
    {
        $this->app->setLocale('en');

        $category = new Category();
        $category->save();

        DB::table('translate')->insert([
            'page_id' => $category->id,
            'type' => 'category',
            'code' => 'en',
            'title' => 'English Cat',
        ]);
        DB::table('translate')->insert([
            'page_id' => $category->id,
            'type' => 'category',
            'code' => 'ru',
            'title' => 'Russian Cat',
        ]);

        $categories = Category::getCategories();

        $this->assertCount(1, $categories);
        $this->assertCount(1, $categories->first()->translate);
        $this->assertEquals('English Cat', $categories->first()->translate->first()->title);
    }
}
