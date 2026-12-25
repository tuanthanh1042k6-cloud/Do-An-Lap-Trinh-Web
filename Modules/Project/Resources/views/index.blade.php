@extends('layout')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">Dự án</h1>
            <p class="text-sm text-slate-500">Lập dự án, chia việc, theo dõi tiến độ &amp; nghiệm thu</p>
        </div>

        @if (auth()->user()?->can('create', \Modules\Project\Models\Project::class))
            <a href="{{ route('projects.create') ?? '#' }}"
               class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">
                Tạo dự án
            </a>
        @endif
    </div>

    <form method="GET" class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm dự án..." class="rounded border px-3 py-2" />
        <select name="status" class="rounded border px-3 py-2">
            <option value="">Tất cả trạng thái</option>
            <option value="draft" @selected(request('status') === 'draft')>Nháp</option>
            <option value="active" @selected(request('status') === 'active')>Đang chạy</option>
            <option value="review" @selected(request('status') === 'review')>Chờ nghiệm thu</option>
            <option value="closed" @selected(request('status') === 'closed')>Đã đóng</option>
        </select>
        <button type="submit" class="rounded border px-4 py-2">Lọc</button>
    </form>

    @if (empty($projects) || count($projects) === 0)
        @include('project::partials.empty-state', [
            'title' => 'Chưa có dự án nào',
            'description' => 'Hãy tạo dự án đầu tiên hoặc đổi bộ lọc để xem kết quả.',
        ])
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($projects as $project)
                <div class="rounded-xl border p-4">
                    <div class="font-semibold">{{ $project->name ?? 'Tên dự án' }}</div>
                    <div class="mt-1 text-sm text-slate-500">
                        Trạng thái: {{ $project->status ?? 'draft' }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @include('project::partials.ai-panel')
</div>
@endsection
