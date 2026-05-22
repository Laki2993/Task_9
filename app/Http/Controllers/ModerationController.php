<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;

class ModerationController extends Controller
{
    private $logFile;
    
    public function __construct()
    {
        $this->logFile = storage_path('moderation_logs.json');
    }
    
    public function index()
    {
        return view('moderator');
    }
    
    public function moderate(Request $request)
    {
        $request->validate([
            'comment' => 'required|string|min:1|max:1000'
        ]);
        
        $comment = $request->input('comment');
        
        $result = $this->classifyComment($comment);
        
        $this->saveLog($comment, $result);
        
        return response()->json([
            'status' => $result['status'],
            'confidence' => $result['confidence'],
            'comment' => $comment
        ]);
    }
    
    private function classifyComment(string $comment): array
    {
        $token = env('GITHUB_TOKEN');
        
        $prompt = "Ты модератор комментариев. Классифицируй комментарий в одну из категорий:

- ok: обычный безопасный комментарий
- spam: реклама, ссылки, повторяющиеся сообщения
- toxic: оскорбления, агрессия, нецензурная лексика
- needs_review: спорный, требует проверки человеком

Ответь ТОЛЬКО в формате JSON: {\"status\": \"категория\", \"confidence\": 0.95}

Комментарий: \"{$comment}\"";
        
        $response = Http::withoutVerifying()
            ->withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
            ])->post('https://models.inference.ai.azure.com/chat/completions', [
                'model' => 'gpt-4.1-nano',
                'messages' => [
                    ['role' => 'user', 'content' => $prompt]
                ],
                'temperature' => 0.1,
                'max_tokens' => 100
            ]);
        
        if (!$response->successful()) {
            return ['status' => 'needs_review', 'confidence' => 0.5];
        }
        
        $result = $response->json()['choices'][0]['message']['content'] ?? '';
        $result = preg_replace('/```json\s*|\s*```/', '', $result);
        $result = trim($result);
        
        $data = json_decode($result, true);
        
        return [
            'status' => $data['status'] ?? 'needs_review',
            'confidence' => $data['confidence'] ?? 0.5
        ];
    }
    
    private function saveLog(string $comment, array $result): void
    {
        $logs = [];
        
        if (File::exists($this->logFile)) {
            $logs = json_decode(File::get($this->logFile), true);
        }
        
        $logs[] = [
            'id' => time() . rand(100, 999),
            'comment' => $comment,
            'status' => $result['status'],
            'confidence' => $result['confidence'],
            'ip' => request()->ip(),
            'created_at' => now()->toDateTimeString()
        ];
        
        $logs = array_slice($logs, -100);
        
        File::put($this->logFile, json_encode($logs, JSON_PRETTY_PRINT));
    }
    
    public function history(Request $request)
    {
        $logs = [];
        
        if (File::exists($this->logFile)) {
            $logs = json_decode(File::get($this->logFile), true);
            $logs = array_reverse($logs);
        }
        
        if ($request->wantsJson()) {
            return response()->json($logs);
        }
        
        return view('moderation-history', ['logs' => $logs]);
    }
}