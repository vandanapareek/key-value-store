<?php

namespace App\Http\Controllers;

use App\Models\ObjectVersion;
use Illuminate\Http\Request;

class ObjectController extends Controller
{
    
    public function store(Request $request)
    {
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
    

 
    public function show(Request $request, string $key)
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

    public function getAllRecords()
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
