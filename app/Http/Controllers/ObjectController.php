<?php

namespace App\Http\Controllers;

use App\Models\ObjectVersion;
use Illuminate\Http\Request;

/**
 * Handles API operations for storing and retrieving
 * versioned key-value objects.
 * @author Vandana Pareek
 */

class ObjectController extends Controller
{
    
    /**
     * Creates a new version of a key-value object.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
    */
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        // Check raw payload size FIRST before parsing JSON (1 MB = 1048576 bytes)
        if (strlen($request->getContent()) > 1048576) {
            return response()->json([
                'message' => 'Payload exceeds the maximum allowed size of 1 MB.',
            ], 413);
        }

        // Get the JSON request body
        $data = $request->json()->all();
    
        // Ensure exactly one key-value pair is provided
        if (count($data) !== 1) {
            return response()->json([
                'message' => 'Request must contain exactly one key-value pair.',
            ], 422);
        }
    
        // Extract the key and value
        $key = array_key_first($data);
        $value = $data[$key];

        // Validate the key
        if (!is_string($key) || trim($key) === '' || mb_strlen($key) > 255) {
            return response()->json([
                'message' => 'Key must be a non-empty string with a maximum length of 255 characters.',
            ], 422);
        }

        if ($value === null) {
            return response()->json([
                'message' => 'Value cannot be null.',
            ], 422);
        }

        // Create a new version
        $record = ObjectVersion::create([
            'object_key' => $key,
            'value' => $value,
            'timestamp' => now()->timestamp,
        ]);
    
        return response()->json([
            'message' => 'Object version created successfully.',
            'data' => $record,
        ], 201);
    }
    

    /**
     * Retrieves the latest value for a key
     * at a specified UNIX timestamp.
     *
     * @param Request $request
     * @param string $key
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, string $key): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'timestamp' => ['sometimes', 'integer', 'min:0'],
        ]);

        $query = ObjectVersion::where('object_key', $key);

        // If a timestamp is provided, only consider versions
        // created at or before that time.
        if ($request->has('timestamp')) {
            $query->where('timestamp', '<=', $request->query('timestamp'));
        }

        // Get the most recent eligible version.
        $record = $query
            ->orderByDesc('timestamp')
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return response()->json([
                'message' => 'Key not found for the requested time.',
            ], 404);
        }

        return response()->json([
            'key' => $record->object_key,
            'value' => $record->value,
            'timestamp' => $record->timestamp,
        ]);
    }

    /**
     * Retrieves all stored versions of all keys.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllRecords(): \Illuminate\Http\JsonResponse
    {
        $records = ObjectVersion::orderBy('object_key')
            ->orderBy('timestamp')
            ->orderBy('id')
            ->get();
    
        return response()->json(
            $records->map(function ($record) {
                return [
                    'key' => $record->object_key,
                    'value' => $record->value,
                    'timestamp' => $record->timestamp,
                ];
            })
        );
    }
}
