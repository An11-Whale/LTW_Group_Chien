<?php
namespace App\Http\Controllers;
use App\Services\ModuleRegistry;
use Illuminate\Http\Request;
class SystemModuleController { public function index(ModuleRegistry $registry){return view('admin.system-config',['modules'=>$registry->all()]);} public function update(Request $request,string $module,ModuleRegistry $registry){$v=$request->validate(['enabled'=>['required','boolean'],'label'=>['required','string','max:100'],'sort_order'=>['required','integer','min:0']]);$registry->update($module,$v);return back()->with('status','Đã cập nhật cấu hình module.');} }
