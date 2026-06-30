<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\PostCreateNumber;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PostCreateNumberTest extends TestCase
{
    private function makeValidator(array $data): \Illuminate\Validation\Validator
    {
        $request = new PostCreateNumber();
        return Validator::make($data, $request->rules());
    }

    public function test_authorize_returns_true()
    {
        $request = new PostCreateNumber();
        $this->assertTrue($request->authorize());
    }

    public function test_phone_is_required()
    {
        $validator = $this->makeValidator([]);
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('phone', $validator->errors()->toArray());
    }

    public function test_phone_must_be_string()
    {
        $validator = $this->makeValidator(['phone' => 12345678]);
        $this->assertTrue($validator->fails());
    }

    public function test_phone_minimum_length_is_6()
    {
        $validator = $this->makeValidator(['phone' => '12345']);
        $this->assertTrue($validator->fails());

        $validator = $this->makeValidator(['phone' => '123456']);
        $this->assertFalse($validator->fails());
    }

    public function test_phone_maximum_length_is_30()
    {
        $validator = $this->makeValidator(['phone' => str_repeat('1', 31)]);
        $this->assertTrue($validator->fails());

        $validator = $this->makeValidator(['phone' => str_repeat('1', 30)]);
        $this->assertFalse($validator->fails());
    }

    public function test_valid_phone_passes_validation()
    {
        $validator = $this->makeValidator(['phone' => '+37498123456']);
        $this->assertFalse($validator->fails());
    }

    public function test_phone_with_exact_6_characters_passes()
    {
        $validator = $this->makeValidator(['phone' => '123456']);
        $this->assertFalse($validator->fails());
    }

    public function test_phone_with_exact_30_characters_passes()
    {
        $validator = $this->makeValidator(['phone' => str_repeat('9', 30)]);
        $this->assertFalse($validator->fails());
    }

    public function test_empty_phone_fails()
    {
        $validator = $this->makeValidator(['phone' => '']);
        $this->assertTrue($validator->fails());
    }
}
