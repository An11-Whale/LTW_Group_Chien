<?php
namespace Modules\AI\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\AI\Services\{Settings, Ollama, VectorStore};
use Modules\AI\Models\DocumentVersion;

class SettingsController
{
    public function index(Settings $settings)
    {
        return view('ai::settings', ['settings' => $settings, 'counts' => DocumentVersion::select('status')
            ->get()->countBy('status'), 'pendingJobs' => DB::table('jobs')->whereIn('queue', ['ai','ai-chat','ai-graph'])->count(),
            'failedJobs' => DB::table('failed_jobs')->count()]);
    }
    public function update(Request $request)
    {
        $values = $request->validate(['ollama_url' => ['required','url:http,https','max:255'], 'chat_model' => ['required','regex:/^qwen2\.5:[a-zA-Z0-9._-]+$/','max:100']]);
        foreach ($values as $key => $value) DB::table('ai_settings')->updateOrInsert(['key' => $key], [
            'value' => rtrim($value, '/'), 'created_at' => now(), 'updated_at' => now(),
        ]);
        return back()->with('status', 'Đã lưu cấu hình AI. Các tác vụ mới sẽ dùng cấu hình này.');
    }
    public function health(Ollama $ollama, VectorStore $vectors, Settings $settings)
    {
        $status = [];
        try {
            $models = $ollama->models();
            $status['ollama'] = ['ok' => true, 'models' => $models,
                'chat_ready' => in_array($settings->get('chat_model'), $models),
                'embedding_ready' => in_array($settings->get('embedding_model').':latest', $models) || in_array($settings->get('embedding_model'), $models)];
        } catch (\Throwable $e) { $status['ollama'] = ['ok' => false, 'message' => 'Không kết nối được Ollama.']; }
        try { $status['qdrant'] = ['ok' => $vectors->healthy()]; }
        catch (\Throwable $e) { $status['qdrant'] = ['ok' => false]; }
        return response()->json($status);
    }
}
