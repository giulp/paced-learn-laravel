<?php

namespace App\Http\Controllers;

use App\Models\BaseText;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BaseTextController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = BaseText::with(['user', 'topics', 'textPrompts']);
        
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        
        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('content', 'like', '%' . $request->search . '%');
        }
        
        $baseTexts = $query->paginate($request->get('per_page', 15));
        
        return view('texts.index', compact('baseTexts'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'user_id' => 'required|exists:users,id',
            'topic_ids' => 'sometimes|array',
            'topic_ids.*' => 'exists:topics,id'
        ]);

        $baseText = BaseText::create([
            'title' => $request->title,
            'content' => $request->content,
            'user_id' => $request->user_id,
            'created' => now(),
            'updated' => now(),
        ]);

        if ($request->has('topic_ids')) {
            $baseText->topics()->sync($request->topic_ids);
        }

        return response()->json($baseText->load(['user', 'topics', 'textPrompts']), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $baseText = BaseText::findOrFail($id);
        \Log::info('BaseTextController::show - Resolved BaseText ID: ' . $baseText->id);
        \Log::info('BaseTextController::show - BaseText exists: true');
        \Log::info('BaseTextController::show - BaseText content length: ' . strlen($baseText->content));
        
        $baseText->load(['user', 'topics', 'textPrompts']);
        return view('texts.show', ['baseText' => $baseText]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, BaseText $baseText): JsonResponse
    {
        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'topic_ids' => 'sometimes|array',
            'topic_ids.*' => 'exists:topics,id'
        ]);

        $baseText->update(array_merge(
            $request->only(['title', 'content']),
            ['updated' => now()]
        ));

        if ($request->has('topic_ids')) {
            $baseText->topics()->sync($request->topic_ids);
        }

        return response()->json($baseText->load(['user', 'topics', 'textPrompts']));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BaseText $baseText): JsonResponse
    {
        $baseText->delete();

        return response()->json(['message' => 'BaseText deleted successfully']);
    }
}
