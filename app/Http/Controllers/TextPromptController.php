<?php

namespace App\Http\Controllers;

use App\Models\TextPrompt;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TextPromptController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = TextPrompt::with(['baseText']);
        
        if ($request->has('base_text_id')) {
            $query->where('base_text_id', $request->base_text_id);
        }
        
        if ($request->has('due_for_review')) {
            $query->where('updated_at', '<=', now()->subDays($request->get('interval', 1)));
        }
        
        $textPrompts = $query->paginate($request->get('per_page', 15));
        
        return response()->json($textPrompts);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'question' => 'nullable|string',
            'answer' => 'nullable|string',
            'question_image' => 'nullable|string|max:255',
            'answer_image' => 'nullable|string|max:255',
            'repetitions' => 'required|integer|min:0',
            'interval' => 'required|integer|min:1',
            'easyness' => 'required|numeric|min:1.3',
            'base_text_id' => 'required|exists:base_texts,id'
        ]);

        $textPrompt = TextPrompt::create([
            'question' => $request->question,
            'answer' => $request->answer,
            'question_image' => $request->question_image,
            'answer_image' => $request->answer_image,
            'repetitions' => $request->repetitions,
            'interval' => $request->interval,
            'easyness' => $request->easyness,
            'base_text_id' => $request->base_text_id,
            'created' => now(),
            'updated' => now(),
        ]);

        return response()->json($textPrompt->load('baseText'), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(TextPrompt $textPrompt): JsonResponse
    {
        return response()->json($textPrompt->load('baseText'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TextPrompt $textPrompt): JsonResponse
    {
        $request->validate([
            'question' => 'sometimes|nullable|string',
            'answer' => 'sometimes|nullable|string',
            'question_image' => 'sometimes|nullable|string|max:255',
            'answer_image' => 'sometimes|nullable|string|max:255',
            'repetitions' => 'sometimes|required|integer|min:0',
            'interval' => 'sometimes|required|integer|min:1',
            'easyness' => 'sometimes|required|numeric|min:1.3'
        ]);

        $textPrompt->update(array_merge(
            $request->only(['question', 'answer', 'question_image', 'answer_image', 'repetitions', 'interval', 'easyness']),
            ['updated' => now()]
        ));

        return response()->json($textPrompt->load('baseText'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TextPrompt $textPrompt): JsonResponse
    {
        $textPrompt->delete();

        return response()->json(['message' => 'TextPrompt deleted successfully']);
    }

    /**
     * Update spaced repetition parameters based on user performance
     */
    public function updateRepetition(Request $request, TextPrompt $textPrompt): JsonResponse
    {
        $request->validate([
            'quality' => 'required|integer|min:0|max:5'
        ]);

        $textPrompt->updateSpacedRepetition($request->quality);

        return response()->json([
            'message' => 'Spaced repetition parameters updated',
            'next_review_date' => $textPrompt->getNextReviewDate(),
            'prompt' => $textPrompt
        ]);
    }

    /**
     * Get prompts due for review
     */
    public function getDuePrompts(Request $request): JsonResponse
    {
        $userId = $request->get('user_id');
        
        $query = TextPrompt::with(['baseText'])
            ->join('base_texts', 'text_prompts.base_text_id', '=', 'base_texts.id')
            ->where('text_prompts.updated_at', '<=', now()->subDays(1));
            
        if ($userId) {
            $query->where('base_texts.user_id', $userId);
        }
        
        $duePrompts = $query->select('text_prompts.*')->paginate($request->get('per_page', 15));
        
        return response()->json($duePrompts);
    }
}
