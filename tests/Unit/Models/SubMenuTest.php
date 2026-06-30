<?php

namespace Tests\Unit\Models;

use App\Models\Menu;
use App\Models\SubMenu;
use App\Models\Translate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SubMenuTest extends TestCase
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

    public function test_submenu_uses_correct_table_name()
    {
        $submenu = new SubMenu();
        $this->assertEquals('sub_menus', $submenu->getTable());
    }

    public function test_submenu_has_many_translate_relationship()
    {
        $submenu = new SubMenu();
        $submenu->menu_id = 1;
        $submenu->price = 100;
        $submenu->save();

        DB::table('translate')->insert([
            'page_id' => $submenu->id,
            'type' => 'submenu',
            'code' => 'en',
            'title' => 'Test Submenu',
        ]);

        $translates = $submenu->translate;

        $this->assertCount(1, $translates);
        $this->assertEquals('Test Submenu', $translates->first()->title);
    }

    public function test_submenu_translate_filters_by_type_submenu()
    {
        $submenu = new SubMenu();
        $submenu->menu_id = 1;
        $submenu->price = 50;
        $submenu->save();

        DB::table('translate')->insert([
            'page_id' => $submenu->id,
            'type' => 'submenu',
            'code' => 'en',
            'title' => 'SubMenu Title',
        ]);
        DB::table('translate')->insert([
            'page_id' => $submenu->id,
            'type' => 'menu',
            'code' => 'en',
            'title' => 'Menu Title',
        ]);

        $translates = $submenu->translate;

        $this->assertCount(1, $translates);
        $this->assertEquals('SubMenu Title', $translates->first()->title);
    }

    public function test_submenu_belongs_to_menu()
    {
        $menu = new Menu();
        $menu->save();

        $submenu = new SubMenu();
        $submenu->menu_id = $menu->id;
        $submenu->price = 100;
        $submenu->save();

        $relatedMenus = $submenu->menu;

        $this->assertNotNull($relatedMenus);
    }

    public function test_store_submenu_creates_submenu_with_translations()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
            ['name' => 'Russian', 'code' => 'ru'],
        ]);

        $menu = new Menu();
        $menu->save();

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'cat' => $menu->id,
            'price' => 500,
            'translate' => 'submenu',
            'title_en' => 'English Submenu',
            'title_ru' => 'Russian Submenu',
            'subtitle_en' => null,
            'subtitle_ru' => null,
            'content_en' => null,
            'content_ru' => null,
        ]);

        $submenu = SubMenu::storeSubmenu($request);

        $this->assertNotNull($submenu->id);
        $this->assertEquals($menu->id, $submenu->menu_id);
        $this->assertEquals(500, $submenu->price);
        $this->assertDatabaseHas('translate', [
            'page_id' => $submenu->id,
            'type' => 'submenu',
            'code' => 'en',
            'title' => 'English Submenu',
        ]);
        $this->assertDatabaseHas('translate', [
            'page_id' => $submenu->id,
            'type' => 'submenu',
            'code' => 'ru',
            'title' => 'Russian Submenu',
        ]);
    }

    public function test_update_submenu_updates_existing_record()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $menu = new Menu();
        $menu->save();

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'cat' => $menu->id,
            'price' => 100,
            'translate' => 'submenu',
            'title_en' => 'Original',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        $submenu = SubMenu::storeSubmenu($request);

        $updateRequest = new \Illuminate\Http\Request();
        $updateRequest->setMethod('PUT');
        $updateRequest->merge([
            'cat' => $menu->id,
            'price' => 200,
            'translate' => 'submenu',
            'title_en' => 'Updated',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        $updated = SubMenu::updateSubmenu($updateRequest, $submenu->id);

        $this->assertEquals(200, $updated->price);
        $this->assertDatabaseHas('translate', [
            'page_id' => $submenu->id,
            'type' => 'submenu',
            'code' => 'en',
            'title' => 'Updated',
        ]);
    }

    public function test_delete_item_row_removes_submenu_and_translations()
    {
        $this->app['config']->set('lang', [
            ['name' => 'English', 'code' => 'en'],
        ]);

        $menu = new Menu();
        $menu->save();

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'cat' => $menu->id,
            'price' => 100,
            'translate' => 'submenu',
            'title_en' => 'To Delete',
            'subtitle_en' => null,
            'content_en' => null,
        ]);

        $submenu = SubMenu::storeSubmenu($request);
        $submenuId = $submenu->id;

        $result = SubMenu::deleteItemRow($submenuId);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('sub_menus', ['id' => $submenuId]);
        $this->assertDatabaseMissing('translate', [
            'page_id' => $submenuId,
            'type' => 'submenu',
        ]);
    }

    public function test_get_submenu_returns_submenus_with_locale_translations()
    {
        $this->app->setLocale('en');

        $submenu = new SubMenu();
        $submenu->menu_id = 1;
        $submenu->price = 100;
        $submenu->save();

        DB::table('translate')->insert([
            'page_id' => $submenu->id,
            'type' => 'submenu',
            'code' => 'en',
            'title' => 'English Sub',
        ]);
        DB::table('translate')->insert([
            'page_id' => $submenu->id,
            'type' => 'submenu',
            'code' => 'ru',
            'title' => 'Russian Sub',
        ]);

        $submenus = SubMenu::getSubmenu();

        $this->assertCount(1, $submenus);
        $this->assertCount(1, $submenus->first()->translate);
        $this->assertEquals('English Sub', $submenus->first()->translate->first()->title);
    }
}
