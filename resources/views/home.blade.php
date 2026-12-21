@extends('layout')
@section('title','Ứng dụng | ERP Core')
@section('content')
<div class="mb-8"><p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">Workspace</p><h1 class="mt-2 text-3xl font-bold">Trung tâm ứng dụng</h1><p class="mt-2 text-slate-500">Chọn một phân hệ để bắt đầu công việc.</p></div>
<input id="module-search" class="mb-7 w-full max-w-md rounded-xl border bg-white px-4 py-3" placeholder="Tìm ứng dụng…">
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">@forelse($modules as $module)<a data-module="{{ mb_strtolower($module['label'].' '.$module['code']) }}" href="{{ $module['route'] ?? '#' }}" class="rounded-2xl border bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"><span class="mb-4 grid h-12 w-12 place-items-center rounded-xl text-xl text-white" style="background:{{ $module['color'] ?? '#6366f1' }}">{{ $module['icon'] ?? '◈' }}</span><span class="font-semibold">{{ $module['label'] }}</span><span class="mt-1 block text-xs text-slate-400">{{ $module['group'] ?? 'ERP' }}</span></a>@empty<p class="col-span-full rounded-xl border border-dashed p-8 text-slate-500">Chưa có module nào được bật.</p>@endforelse</div>
<script>document.getElementById('module-search').addEventListener('input',e=>{const q=e.target.value.toLocaleLowerCase('vi');document.querySelectorAll('[data-module]').forEach(el=>el.hidden=!el.dataset.module.includes(q))})</script>
@endsection
