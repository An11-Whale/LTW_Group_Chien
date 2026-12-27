<?php

require __DIR__.'/bootstrap.php';
requireTestDatabase();

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Knowledge\Database\Seeders\KnowledgePermissionSeeder;
use Modules\Knowledge\Policies\ArticlePolicy;
use Modules\Knowledge\Policies\TopicPolicy;
use Spatie\Permission\Models\Permission;

function check(bool $ok, string $label): void
{
    if (! $ok) throw new RuntimeException('FAIL: '.$label);
    echo "OK: $label\n";
}

DB::beginTransaction();
try {
    (new KnowledgePermissionSeeder)->run();
    Permission::firstOrCreate(['name' => 'access Knowledge', 'guard_name' => 'web']);

    $make = fn (string $email) => User::firstOrCreate(
        ['email' => $email],
        ['name' => 'Test', 'password' => \Illuminate\Support\Str::random(32)],
    );
    $author = $make('e.author@erp.test');
    $reader = $make('e.reader@erp.test');
    $author->givePermissionTo('access Knowledge', 'knowledge.topics.create', 'knowledge.articles.create');
    $reader->givePermissionTo('access Knowledge');

    $topics = app(TopicPolicy::class);
    $articles = app(ArticlePolicy::class);

    check($topics->create($author, null), 'tác giả tạo được chủ đề');
    check($articles->create($author, null), 'tác giả soạn được bài');
    check(! $topics->create($reader, null), 'người đọc không tạo được chủ đề');
    check(! $articles->create($reader, null), 'người đọc không soạn được bài');

    $author->revokePermissionTo('knowledge.articles.create');
    check(! $articles->create($author, null), 'thu hồi quyền có hiệu lực');
} finally {
    DB::rollBack();
}
