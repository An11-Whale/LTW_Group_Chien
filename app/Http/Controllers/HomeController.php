<?php
namespace App\Http\Controllers;
use App\Services\ModuleRegistry;
use Illuminate\Http\Request;
class HomeController { public function __invoke(Request $request,ModuleRegistry $registry) { $modules=collect($registry->all())->filter(fn($m)=>(bool)$m['enabled'])->filter(fn($m)=>!$request->user()||$request->user()->is_super_admin||$request->user()->can('access '.$m['code']))->values(); return view('home',compact('modules')); } }
