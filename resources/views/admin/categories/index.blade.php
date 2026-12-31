@extends('admin.layouts.app')

@section('title', __('admin.categories'))

@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('admin.categories') }}</h2>
            <p class="text-slate-600">{{ __('admin.categories_intro') }}</p>
        </div>
        <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
            <svg class="w-5 h-5 me-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            {{ __('admin.categories_new') }}
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="relative overflow-x-auto">
            {{-- Below xl the rows stack into cards, so Edit and Delete are never off-screen. --}}
            <table class="block w-full xl:table">
                <thead class="hidden bg-slate-50 border-b border-slate-200 xl:table-header-group">
                    <tr>
                        <th class="px-3 py-3 text-start text-xs font-medium text-slate-700 uppercase tracking-wider">{{ __('admin.name') }}</th>
                        <th class="px-3 py-3 text-start text-xs font-medium text-slate-700 uppercase tracking-wider">{{ __('admin.name_ar_short') }}</th>
                        <th class="px-3 py-3 text-start text-xs font-medium text-slate-700 uppercase tracking-wider">{{ __('admin.reports') }}</th>
                        <th class="px-3 py-3 text-start text-xs font-medium text-slate-700 uppercase tracking-wider">{{ __('admin.created_date') }}</th>
                        <th class="px-3 py-3 text-end text-xs font-medium text-slate-700 uppercase tracking-wider">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="block divide-y divide-slate-200 xl:table-row-group">
                    @forelse($categories as $category)
                        <tr class="grid grid-cols-[auto_1fr_auto] items-center gap-x-4 gap-y-1 px-4 py-3 hover:bg-slate-50 transition-colors xl:table-row xl:p-0">
                            <td class="col-span-2 min-w-0 xl:px-3 xl:py-4 xl:whitespace-nowrap">
                                <span class="text-sm font-medium text-slate-900">{{ $category->display_name }}</span>
                            </td>
                            <td class="col-span-2 col-start-1 min-w-0 xl:px-3 xl:py-4 xl:whitespace-nowrap">
                                <span class="text-sm text-slate-600">{{ $category->name_ar ?? '-' }}</span>
                            </td>
                            <td class="col-start-1 whitespace-nowrap xl:px-3 xl:py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                    <span class="xl:hidden">{{ __('admin.reports_count', ['count' => $category->reports_count]) }}</span><span class="hidden xl:inline">{{ $category->reports_count }}</span>
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-500 xl:px-3 xl:py-4 xl:text-sm">
                                {{ $category->created_at->format('d/m/Y') }}
                            </td>
                            <td class="col-start-3 row-span-3 row-start-1 -me-3 flex flex-col items-start gap-1 whitespace-nowrap xl:me-0 xl:table-cell xl:space-x-2 xl:px-3 xl:py-4 xl:text-end xl:rtl:space-x-reverse">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium text-slate-600 xl:py-1 hover:text-slate-900">
                                    <svg class="w-4 h-4 me-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                    {{ __('admin.edit') }}
                                </a>
                                {{-- A category in use can't be deleted: its reports would go with it. --}}
                                @if($category->reports_count > 0)
                                    <span class="inline-flex cursor-not-allowed items-center px-3 py-2 text-sm font-medium text-slate-300 xl:py-1" title="{{ __('admin.used_by_reports', ['count' => $category->reports_count]) }}">
                                        <svg class="w-4 h-4 me-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        {{ __('admin.delete') }}
                                    </span>
                                @else
                                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="inline-flex items-center" onsubmit="return confirm(@js(__('admin.confirm_delete_category', ['name' => $category->display_name])))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center px-3 py-2 text-sm font-medium text-red-600 xl:py-1 hover:text-red-700">
                                            <svg class="w-4 h-4 me-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            {{ __('admin.delete') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="block xl:table-row">
                            <td colspan="5" class="block xl:table-cell px-6 py-8 text-center text-slate-500">
                                <svg class="w-12 h-12 mx-auto mb-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                </svg>
                                <p>{{ __('admin.categories_empty') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    @if($categories->hasPages())
        <div class="mt-6">
            {{ $categories->links() }}
        </div>
    @endif
</div>
@endsection
