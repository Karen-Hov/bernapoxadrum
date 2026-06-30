<?php

namespace Tests\Unit\Models;

use App\Models\Menu;
use App\Models\SubMenu;
use App\Models\Translate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('menus', function ($table) {
            $table->id();
            $table->timestamps();
        });

        Schema::create('sub_menus', function ($table) {
            $table->id();
            $table->unsignedBigInteger('menu_id')->nullable();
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

    public function test_menu_has_many_translate_relationship()
    {
        $menu = new Menu();
        $menu->save();

        DB::table('translate')->insert([
            'page_id' => $menu->id,
            'type' => 'menu',
            'code' => 'en',
            'title' => 'Test Menu',
        ]);

        $translates = $menu->translate;

        $this->assertCount(1, $translates);
        $this->assertEquals('Test Menu', $translates->first()->title);
    }

    public function test_menu_translate_filters_by_type_menu()
    {
        $menu = new Menu();
        $menu->save();

        DB::table('translate')->insert([
            'page_id' => $menu->id,
            'type' => 'menu',
            'code' => 'en',
            'title' => 'Menu Title',
        ]);
        DB::table('translate')->insert([
            'page_id' => $menu->id,
            'type' => 'service',
            'code' => 'en',
            'title' => 'Service Title',
        ]);

        $translates = $menu->translate;

        $this->assertCount(1, $translates);
        $this->assertEquals('Menu Title', $translates->first()->title);
    }

    public function test_menu_has_many_submenu_relationship()
    {
        $menu = new Menu();
        $menu->save();

        DB::table('sub_menus')->insert(['menu_id' => $menu->id, 'price' => 100]);
        DB::table('sub_menus')->insert(['menu_id' => $menu->id, 'price' => 200]);

        $submenus = $menu->submenu;

        $this->assertCount(2, $submenus);
    }

    public function test_store_menu_creates_menu_with_translations()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
            ['name' => 'Russian', 'code' => 'ru'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'translate' => 'menu',
            'title_en' => 'English Title',
            'title_ru' => 'Russian Title',
            'subtitle_en' => null,
            'subtitle_ru' => null,
            'content_en' => null,
            'content_ru' => null,
        ]);

        $menu = Menu::storeMenu($request);

        $this->assertNotNull($menu->id);
        $this->assertDatabaseHas('translate', [
            'page_id' => $menu->id,
            'type' => 'menu',
            'code' => 'en',
            'title' => 'English Title',
        ]);
        $this->assertDatabaseHas('translate', [
            'page_id' => $menu->id,
            'type' => 'menu',
            'code' => 'ru',
            'title' => 'Russian Title',
        ]);
    }

    public function test_update_menu_updates_existing_translations()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'translate' => 'menu',
            'title_en' => 'Original Title',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        $menu = Menu::storeMenu($request);

        $updateRequest = new \Illuminate\Http\Request();
        $updateRequest->setMethod('PUT');
        $updateRequest->merge([
            'translate' => 'menu',
            'title_en' => 'Updated Title',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        Menu::updateMenu($updateRequest, $menu->id);

        $this->assertDatabaseHas('translate', [
            'page_id' => $menu->id,
            'type' => 'menu',
            'code' => 'en',
            'title' => 'Updated Title',
        ]);
    }

    public function test_delete_item_row_removes_menu_and_translations()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'translate' => 'menu',
            'title_en' => 'To Delete',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        $menu = Menu::storeMenu($request);
        $menuId = $menu->id;

        $result = Menu::deleteItemRow($menuId);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('menus', ['id' => $menuId]);
        $this->assertDatabaseMissing('translate', [
            'page_id' => $menuId,
            'type' => 'menu',
        ]);
    }

    public function test_get_categories_returns_menus_with_locale_translations()
    {
        $this->app->setLocale('en');

        $menu = new Menu();
        $menu->save();

        DB::table('translate')->insert([
            'page_id' => $menu->id,
            'type' => 'menu',
            'code' => 'en',
            'title' => 'English Menu',
        ]);
        DB::table('translate')->insert([
            'page_id' => $menu->id,
            'type' => 'menu',
            'code' => 'ru',
            'title' => 'Russian Menu',
        ]);

        $categories = Menu::getCategories();

        $this->assertCount(1, $categories);
        $this->assertCount(1, $categories->first()->translate);
        $this->assertEquals('English Menu', $categories->first()->translate->first()->title);
    }
}
