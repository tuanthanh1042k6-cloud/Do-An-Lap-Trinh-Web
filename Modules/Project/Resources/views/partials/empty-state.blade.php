<div class="rounded-xl border border-dashed border-slate-300 p-8 text-center">
    <h3 class="text-base font-semibold text-slate-800">
        {{ $title ?? 'Chưa có dữ liệu' }}
    </h3>
    <p class="mt-1 text-sm text-slate-500">
        {{ $description ?? 'Hiện chưa có bản ghi nào để hiển thị ở trạng thái này.' }}
    </p>
    @if (!empty($actionLabel) && !empty($actionUrl))
        <div class="mt-4">
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>
