@extends('layout')

@section('title', ($project->name ?? 'Chi tiết dự án') . ' | ERP Core')

@section('content')
<div class="space-y-6">
    <!-- Tiêu đề và nút quay lại -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">{{ $project->name ?? 'Chi tiết dự án' }}</h1>
            <p class="text-sm text-slate-500">Khung chi tiết dự án, cấu trúc WBS, tiến độ &amp; khu vực AI</p>
        </div>
        <a href="{{ url('/projects') }}" class="rounded border px-3 py-1.5 text-sm hover:bg-slate-50">
            ← Quay lại danh sách
        </a>
    </div>

    <!-- Chia 2 cột trên màn hình lớn, 1 cột trên điện thoại -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <!-- Cột 1: Công việc & WBS -->
        <div class="rounded-xl border bg-white p-4 space-y-3">
            <h2 class="text-base font-semibold">Công việc &amp; WBS</h2>
            @if (empty($tasks) || count($tasks) === 0)
                @include('project::partials.empty-state', [
                    'title' => 'Chưa có công việc nào',
                    'description' => 'Chưa có task hoặc milestone nào được gán cho dự án này.',
                ])
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($tasks as $task)
                        <li class="rounded border p-2">{{ $task->title ?? 'Task' }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- Cột 2: Mốc tiến độ & Rủi ro -->
        <div class="rounded-xl border bg-white p-4 space-y-3">
            <h2 class="text-base font-semibold">Mốc tiến độ &amp; Rủi ro</h2>
            @if (empty($risks) || count($risks) === 0)
                @include('project::partials.empty-state', [
                    'title' => 'Chưa có snapshot tiến độ',
                    'description' => 'Cần dữ liệu actual time/expense và mốc baseline để theo dõi rủi ro.',
                ])
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($risks as $risk)
                        <li class="rounded border p-2">{{ $risk->title ?? 'Rủi ro tiến độ' }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <!-- Nhúng khung AI (hiển thị trạng thái not_implemented) -->
    @include('project::partials.ai-panel')
</div>
@endsection
