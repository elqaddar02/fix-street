@extends('admin.layouts.app')

@section('title', __('admin.deleted_reports'))

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('admin.reports.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-900">
            <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
            {{ __('admin.reports') }}
        </a>
        <h2 class="mt-2 text-2xl font-bold tracking-tight">{{ __('admin.deleted_reports') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('admin.deleted_reports_intro') }}</p>
    </div>

    <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
        @forelse($reports as $report)
            <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 md:px-6">
                <div class="min-w-0 flex-1 basis-60">
                    <p class="truncate text-sm font-medium text-slate-900">{{ $report->title }}</p>
                    <p class="truncate text-xs text-slate-500">
                        <span class="font-mono">#{{ str_pad((string) $report->id, 6, '0', STR_PAD_LEFT) }}</span> · {{ $report->category->display_name ?? '—' }} · {{ __('admin.deleted_on', ['date' => $report->deleted_at->format('d/m/Y H:i')]) }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.reports.restore', $report) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('admin.restore') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.reports.forceDestroy', $report) }}" onsubmit="return confirm(@js(__('admin.confirm_delete_forever', ['name' => $report->title])))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg px-3 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50">{{ __('admin.delete_forever') }}</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="px-6 py-16 text-center text-sm text-slate-500">{{ __('admin.deleted_reports_empty') }}</li>
        @endforelse
    </ul>

    {{ $reports->links() }}
</div>
@endsection
