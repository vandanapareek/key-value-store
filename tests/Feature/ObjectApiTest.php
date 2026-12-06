<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ObjectApiTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
    
        $this->assertSame(
            ':memory:',
            \Illuminate\Support\Facades\DB::connection()->getDatabaseName()
        );
    }

    public function test_it_rejects_payloads_exceeding_one_megabyte(): void
    {
        // Generate a string slightly over 1 MB (1,048,576 bytes)
        $largeValue = str_repeat('a', 1048600);

        $this->postJson('/object', ['mykey' => $largeValue])
            ->assertStatus(413)
            ->assertJson([
                'message' => 'Payload exceeds the maximum allowed size of 1 MB.',
            ]);
    }

    public function test_it_can_create_a_new_object_version(): void
    {
        $response = $this->postJson('/object', [
            'mykey' => 'value1',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Object version created successfully.',
                'data' => [
                    'object_key' => 'mykey',
                    'value' => 'value1',
                ],
            ]);

        $record = \App\Models\ObjectVersion::where('object_key', 'mykey')
            ->firstOrFail();
        
        $this->assertSame('value1', $record->value);
    }

    public function test_it_can_store_and_retrieve_nested_json_values(): void
    {
        $value = [
            'name' => 'Laptop',
            'specifications' => [
                'ram' => '16GB',
                'storage' => '1TB',
            ],
            'available' => true,
        ];

        $this->postJson('/object', [
            'product' => $value,
        ])->assertStatus(201);

        $response = $this->getJson('/object/product');

        $response->assertStatus(200)
            ->assertJson([
                'key' => 'product',
                'value' => $value,
            ]);
    }


    public function test_it_rejects_a_request_with_multiple_key_value_pairs(): void
    {
        $response = $this->postJson('/object', [
            'key1' => 'value1',
            'key2' => 'value2',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Request must contain exactly one key-value pair.',
            ]);

        $this->assertDatabaseCount('object_versions', 0);
    }

    
    public function test_it_can_store_different_json_value_types(): void
    {
        $values = [
            'string_value' => 'hello',
            'number_value' => 42,
            'boolean_value' => true,
            'array_value' => ['red', 'green', 'blue'],
        ];

        foreach ($values as $key => $value) {
            $this->postJson('/object', [
                $key => $value,
            ])->assertStatus(201);
        }

        foreach ($values as $key => $value) {
            $response = $this->getJson("/object/{$key}");

            $response->assertStatus(200)
                ->assertJson([
                    'key' => $key,
                    'value' => $value,
                ]);
        }
    }


    public function test_it_rejects_null_values(): void
    {
        $response = $this->postJson('/object', [
            'mykey' => null,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Value cannot be null.',
            ]);

        $this->assertDatabaseCount('object_versions', 0);
    }

    public function test_it_rejects_empty_and_whitespace_only_keys(): void
    {
        $emptyKeyResponse = $this->postJson('/object', [
            '' => 'value1',
        ]);

        $emptyKeyResponse->assertStatus(422)
            ->assertJson([
                'message' => 'Key must be a non-empty string with a maximum length of 255 characters.',
            ]);

        $whitespaceKeyResponse = $this->postJson('/object', [
            '   ' => 'value2',
        ]);

        $whitespaceKeyResponse->assertStatus(422)
            ->assertJson([
                'message' => 'Key must be a non-empty string with a maximum length of 255 characters.',
            ]);

        $this->assertDatabaseCount('object_versions', 0);
    }

    public function test_it_rejects_an_empty_request_body(): void
    {
        $response = $this->postJson('/object', []);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Request must contain exactly one key-value pair.',
            ]);

        $this->assertDatabaseCount('object_versions', 0);
    }

    public function test_it_rejects_keys_longer_than_255_characters(): void
    {
        $key = str_repeat('a', 256);

        $response = $this->postJson('/object', [
            $key => 'test value',
        ]);

        $response->assertUnprocessable();
    }
    
    public function test_it_returns_the_latest_value_for_a_key(): void
    {
        $this->postJson('/object', [
            'mykey' => 'value1',
        ]);

        $this->postJson('/object', [
            'mykey' => 'value2',
        ]);

        $response = $this->getJson('/object/mykey');

        $response->assertStatus(200)
            ->assertJson([
                'key' => 'mykey',
                'value' => 'value2',
            ]);
    }

    public function test_it_returns_the_value_at_a_given_timestamp(): void
    {
        $this->travelTo(now()->startOfDay());

        $firstTimestamp = now()->timestamp;

        // Save the first version
        $this->postJson('/object', [
            'mykey' => 'value1',
        ]);

        // Move time forward by five minutes
        $this->travel(5)->minutes();

        // Save the second version
        $this->postJson('/object', [
            'mykey' => 'value2',
        ]);

        // Request a time three minutes after the first version
        $historicalTimestamp = $firstTimestamp + 180;

        $response = $this->getJson(
            "/object/mykey?timestamp={$historicalTimestamp}"
        );

        $response->assertStatus(200)
            ->assertJson([
                'key' => 'mykey',
                'value' => 'value1',
                'timestamp' => $firstTimestamp,
            ]);
    }

    public function test_it_returns_all_stored_versions(): void
    {
        $this->postJson('/object', [
            'mykey' => 'value1',
        ]);

        $this->postJson('/object', [
            'mykey' => 'value2',
        ]);

        $response = $this->getJson('/object/get_all_records');

        $response->assertStatus(200)
            ->assertJsonCount(2)
            ->assertJsonFragment([
                'key' => 'mykey',
                'value' => 'value1',
            ])
            ->assertJsonFragment([
                'key' => 'mykey',
                'value' => 'value2',
            ]);
    }

    public function test_it_returns_404_for_an_unknown_key(): void
    {
        $response = $this->getJson('/object/unknownkey');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Key not found for the requested time.',
            ]);
    }

    public function test_it_returns_404_when_no_version_exists_at_requested_timestamp(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(10));

        $this->postJson('/object', [
            'mykey' => 'value1',
        ]);

        $timestampBeforeCreation = now()->subMinutes(5)->timestamp;

        $response = $this->getJson(
            "/object/mykey?timestamp={$timestampBeforeCreation}"
        );

        $response->assertStatus(404);
    }

    public function test_it_rejects_an_invalid_timestamp(): void
    {
        $this->postJson('/object', [
            'mykey' => 'value1',
        ]);

        $response = $this->getJson('/object/mykey?timestamp=invalid');

        $response->assertStatus(422);
    }
}