<?php

return [
    'ollama_url' => env('AI_OLLAMA_URL', 'http://ollama:11434'),
    'chat_model' => env('AI_CHAT_MODEL', 'qwen2.5:7b'),
    'embedding_model' => env('AI_EMBEDDING_MODEL', 'bge-m3'),
    'qdrant_url' => env('AI_QDRANT_URL', 'http://qdrant:6333'),
    'qdrant_key' => env('AI_QDRANT_KEY', ''),
    'vector_collection' => 'erp_ai_bge_m3',
    'embedding_dimensions' => 1024,
    'timeout' => 180,
    'chunk_chars' => 1800,
    'overlap_chars' => 250,
    'max_upload_kb' => 20480,
    'max_extracted_chars' => 2000000,
    'max_chunks' => 2000,
    'retrieval_limit' => 8,
    'similarity_threshold' => 0.40,
    'graph_extract_chunks' => 12,
];
