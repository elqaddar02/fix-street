@extends('admin.layouts.app')

@section('title', __('admin.users_details_title'))

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('admin.users_profile') }}</h2>
        <p class="text-slate-600">{{ __('admin.users_account_details') }}</p>
    </div>

    <div class="rounded-xl border border-red-200 bg-white p-6 shadow-sm">
        <dl class="grid grid-cols-1 gap-3 md:grid-cols-2">
            <div>
                <dt class="text-xs uppercase text-slate-500">{{ __('admin.name') }}</dt>
                <dd class="mt-1 break-words font-medium text-slate-900">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-slate-500">{{ __('admin.email') }}</dt>
                <dd class="mt-1 break-words font-medium text-slate-900">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-slate-500">{{ __('admin.administrator') }}</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $user->is_admin ? __('admin.yes') : __('admin.no') }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-slate-500">{{ __('admin.active') }}</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $user->active ? __('admin.yes') : __('admin.no') }}</dd>
            </div>
        </dl>

        <div class="mt-6 space-x-2 rtl:space-x-reverse">
            <a href="{{ route('admin.users.index') }}" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">{{ __('admin.back') }}</a>
        </div>
    </div>

    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <div class="mb-4 flex items-baseline justify-between gap-3">
            <h3 class="text-sm font-semibold">{{ __('admin.reports') }}</h3>
            <span class="text-xs text-slate-500">{{ __('admin.reports_count', ['count' => $user->reports_count]) }}</span>
        </div>

        <ul class="divide-y divide-slate-100">
            @forelse($reports as $report)
                <li>
                    <a href="{{ route('admin.reports.show', $report) }}" class="-mx-2 flex items-center gap-3 rounded-lg px-2 py-3 transition-colors hover:bg-slate-50">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $report->title }}</p>
                            <p class="truncate text-xs text-slate-500">
                                {{ $report->category->display_name ?? '—' }} · {{ $report->city->display_name ?? '—' }} · {{ $report->created_at->format('d/m/Y') }}
                            </p>
                        </div>
                        <x-admin.status-pill :status="$report->status" />
                    </a>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-slate-400">{{ __('admin.no_reports') }}</li>
            @endforelse
        </ul>

        @if($reports->hasPages())
            <div class="mt-4 border-t border-slate-200 pt-3">{{ $reports->links() }}</div>
        @endif
    </section>
</div>
@endsection
