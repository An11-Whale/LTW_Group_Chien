<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/bootstrap.php';

$all = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->getName() ?? '', 'modules.knowledge.'));
$business = $all->reject(fn ($r) => str_contains($r->getName(), '.examples.'));
verify($business->count() === 12 && $all->count() === 20, 'K01 có 12 route nghiệp vụ và 8 route mẫu');
verify($all->filter(fn ($r) => $r->uri() === 'modules/knowledge')->count() === 1, 'K01 một trang chính');
foreach (['index'=>['GET',''], 'topics.store'=>['POST','/topics'], 'articles.create'=>['GET','/articles/create'],
    'attachments.store'=>['POST','/attachments'], 'attachments.download'=>['GET','/attachments/versions/{version}'],
    'attachments.revoke'=>['POST','/attachments/{attachment}/revoke'],
    'articles.preview'=>['POST','/articles/preview'], 'articles.edit'=>['GET','/articles/{article}/edit'],
    'articles.editPreview'=>['POST','/articles/{article}/preview'], 'articles.update'=>['POST','/articles/{article}'],
    'articles.store'=>['POST','/articles'], 'articles.show'=>['GET','/articles/{article}'], 'examples.index'=>['GET','/examples']] as $name=>[$method,$uri]) {
    $route = Route::getRoutes()->getByName('modules.knowledge.'.$name);
    verify($route && $route->uri() === 'modules/knowledge'.$uri && in_array($method, $route->methods(), true)
        && !array_diff(['web','module.active:Knowledge','auth','can:access Knowledge'], $route->middleware()),
        "K01 K02 K13 $name");
}
