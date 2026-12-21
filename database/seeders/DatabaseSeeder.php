<?php
namespace Database\Seeders;
use App\Models\SystemModule;use App\Services\ModuleRegistry;use Illuminate\Database\Seeder;use Spatie\Permission\Models\Permission;
class DatabaseSeeder extends Seeder { public function run():void{foreach(app(ModuleRegistry::class)->all() as $m){SystemModule::updateOrCreate(['code'=>$m['code']],collect($m)->only(['label','icon','color','enabled','sort_order'])->all());Permission::firstOrCreate(['name'=>'access '.$m['code'],'guard_name'=>'web']);}} }
