<?php
// Chỉ chạy trên DB knw_test_* trống, riêng cho ca nâng cấp.
use App\Models\User;
use Illuminate\Support\Facades\{Artisan, DB, Schema};
use Illuminate\Support\Str;

require __DIR__.'/bootstrap.php';
requireTestDatabase();
$db = DB::connection();
verify(Schema::getTables($db->getDriverName() === 'mysql' ? $db->getDatabaseName() : null) === [],
    'K14 DB thử trống');
verify(Artisan::call('migrate', ['--force'=>true, '--path'=>['database/migrations']]) === 0, 'K14 cài lõi');
$user = User::create(['name'=>'Test','email'=>'upgrade@erp.test','password'=>Str::random(32)]);
DB::table('training_records')->insert([
    'id'=>(string) Str::uuid(), 'owner_id'=>$user->id, 'module'=>'Knowledge', 'title'=>'Mẫu nâng cấp',
    'payload'=>'{}', 'payload_hash'=>hash('sha256','{}'), 'idempotency_key'=>(string) Str::uuid(),
]);
$before = DB::table('training_records')->get();
$paths = array_map(fn ($path) => 'Modules/Knowledge/Database/Migrations/'.basename($path),
    glob(__DIR__.'/../Database/Migrations/2026_12_28_09*.php'));
verify(count($paths) === 4 && Artisan::call('migrate', ['--force'=>true, '--path'=>$paths]) === 0, 'K14 cài bốn migration tuần 1');
$topic = DB::table('knowledge_topics')->insertGetId([
    'scope_key'=>'demo', 'name'=>'Cũ', 'created_by'=>$user->id, 'status'=>'active',
    'idempotency_key'=>(string) Str::uuid(), 'creation_hash'=>hash('sha256','topic'),
]);
$article = DB::table('knowledge_articles')->insertGetId([
    'scope_key'=>'demo', 'topic_id'=>$topic, 'author_id'=>$user->id, 'status'=>'draft',
    'idempotency_key'=>(string) Str::uuid(), 'creation_hash'=>hash('sha256','article'),
]);
DB::table('knowledge_article_versions')->insert([
    'article_id'=>$article, 'version_number'=>1, 'editor_id'=>$user->id, 'title'=>'Bài cũ', 'content'=>'Giữ nguyên tuần 1',
]);
verify(Artisan::call('migrate', ['--force'=>true]) === 0, 'K14 chạy migration còn lại');
verify(Schema::hasTable('knowledge_attachment_versions') && Schema::hasTable('knowledge_attachments')
    && Schema::hasTable('knowledge_draft_requests')
    && DB::table('knowledge_articles')->find($article)->parent_id === null
    && DB::table('knowledge_article_versions')->where('article_id',$article)->sole()->content === 'Giữ nguyên tuần 1',
    'K14 nâng cấp MF01 giữ nguyên bản nháp cũ');
foreach (['audits','topics','articles','article_versions'] as $name) {
    verify(Schema::hasTable('knowledge_'.$name), "K14 knowledge_$name");
}
verify($before->count() === 1 && $before->toJson() === DB::table('training_records')->get()->toJson(),
    'K14 training_records 1 → 1 và giữ nguyên nội dung');
