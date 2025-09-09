<?php

namespace App\Http\Controllers;

use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TopicController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Topic::with(['baseTexts']);
        
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
        }
        
        $topics = $query->paginate($request->get('per_page', 15));
        
        return response()->json($topics);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:topics,name',
            'description' => 'nullable|string'
        ]);

        $topic = Topic::create([
            'name' => $request->name,
            'description' => $request->description,
            'created' => now(),
            'updated' => now(),
        ]);

        return response()->json($topic->load('baseTexts'), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Topic $topic): JsonResponse
    {
        return response()->json($topic->load('baseTexts'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Topic $topic): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:topics,name,' . $topic->id,
            'description' => 'sometimes|nullable|string'
        ]);

        $topic->update(array_merge(
            $request->only(['name', 'description']),
            ['updated' => now()]
        ));

        return response()->json($topic->load('baseTexts'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Topic $topic): JsonResponse
    {
        $topic->delete();

        return response()->json(['message' => 'Topic deleted successfully']);
    }

    /**
     * Get topics with their base text count
     */
    public function getTopicsWithStats(): JsonResponse
    {
        $topics = Topic::withCount('baseTexts')->get();
        
        return response()->json($topics);
    }
}
