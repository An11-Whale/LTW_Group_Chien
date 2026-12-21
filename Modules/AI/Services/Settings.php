<?php
namespace Modules\AI\Services;

use Illuminate\Support\Facades\DB;

class Settings
{
    public function get(string $key): mixed
    {
        // Embedding settings are fixed by environment to avoid mixing vector spaces.
        if (in_array($key, ['ollama_url', 'chat_model'], true)) {
            return DB::table('ai_settings')->where('key', $key)->value('value') ?? config('ai.'.$key);
        }
        return config('ai.'.$key);
    }
}
