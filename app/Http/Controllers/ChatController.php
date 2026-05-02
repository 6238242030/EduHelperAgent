<?php

namespace App\Http\Controllers;

use App\AiAgents\EduHelperAgent;
use Illuminate\Http\Request;
use Throwable;

class ChatController extends Controller
{
    public function index()
    {
        return view('chat.index');
    }

    public function history(Request $request)
    {
        $sessionId = $request->session()->getId();

        try {
            $agent    = EduHelperAgent::for($sessionId);
            $messages = $agent->chatHistory()->getMessages()->all();

            $history = collect($messages)
                ->filter(fn($m) => in_array($m->getRole(), ['user', 'assistant']))
                ->map(fn($m) => [
                    'role'    => $m->getRole(),
                    'content' => $m->getContentAsString(),
                ])
                ->values();

            return response()->json(['history' => $history]);
        } catch (Throwable $e) {
            return response()->json(['history' => []]);
        }
    }

    public function send(Request $request)
    {
        $request->validate(['message' => 'required|string|max:500']);

        $sessionId = $request->session()->getId();

        try {
            $reply = EduHelperAgent::for($sessionId)->respond($request->input('message'));
            return response()->json(['reply' => $reply]);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['reply' => '⚠️ Error: ' . $e->getMessage()], 200);
        }
    }

    public function reset(Request $request)
    {
        $sessionId = $request->session()->getId();

        try {
            EduHelperAgent::for($sessionId)->clearHistory();
        } catch (Throwable $e) {
            report($e);
        }

        return response()->json(['status' => 'ok']);
    }
}
