<?php

namespace Tests\Unit\Models;

use App\Models\Gallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('gallery', function ($table) {
            $table->id();
            $table->unsignedBigInteger('relation_id')->nullable();
            $table->string('type')->nullable();
            $table->string('file')->nullable();
        });
    }

    public function test_gallery_uses_correct_table_name()
    {
        $gallery = new Gallery();
        $this->assertEquals('gallery', $gallery->getTable());
    }

    public function test_gallery_has_no_timestamps()
    {
        $gallery = new Gallery();
        $this->assertFalse($gallery->timestamps);
    }

    public function test_store_gallery_creates_records_from_comma_separated_files()
    {
        $request = [
            'files' => ['image1.jpg,image2.jpg,image3.jpg'],
            'translate' => 'service',
        ];

        $result = Gallery::storeGallery($request, 5);

        $this->assertTrue($result);
        $this->assertDatabaseCount('gallery', 3);
        $this->assertDatabaseHas('gallery', [
            'relation_id' => 5,
            'type' => 'service',
            'file' => 'image1.jpg',
        ]);
        $this->assertDatabaseHas('gallery', [
            'relation_id' => 5,
            'type' => 'service',
            'file' => 'image2.jpg',
        ]);
        $this->assertDatabaseHas('gallery', [
            'relation_id' => 5,
            'type' => 'service',
            'file' => 'image3.jpg',
        ]);
    }

    public function test_store_gallery_with_single_file()
    {
        $request = [
            'files' => ['single_image.png'],
            'translate' => 'menu',
        ];

        $result = Gallery::storeGallery($request, 10);

        $this->assertTrue($result);
        $this->assertDatabaseCount('gallery', 1);
        $this->assertDatabaseHas('gallery', [
            'relation_id' => 10,
            'type' => 'menu',
            'file' => 'single_image.png',
        ]);
    }

    public function test_store_gallery_returns_true()
    {
        $request = [
            'files' => ['file.jpg'],
            'translate' => 'category',
        ];

        $result = Gallery::storeGallery($request, 1);

        $this->assertTrue($result);
    }
}
