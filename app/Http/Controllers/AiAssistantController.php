<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatRequest;
use App\Services\HealthAiAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function send(ChatRequest $request, HealthAiAssistantService $assistant): JsonResponse
    {
        $user = $request->user();
        $message = $request->validated('message');

        // Dipanggil sebelum menyimpan agar riwayat tidak memuat pesan ini dua kali.
        $reply = $assistant->reply($user, $message);

        $user->chatMessages()->create([
            'role' => 'user',
            'content' => $message,
            'source' => $reply['source'] === 'safety' ? 'safety' : null,
        ]);
        $user->chatMessages()->create(['role' => 'assistant'] + $reply);

        return response()->json(['reply' => $reply['content'], 'source' => $reply['source']]);
    }

    public function clear(Request $request): JsonResponse
    {
        $request->user()->chatMessages()->delete();

        return response()->json(['ok' => true]);
    }
}
