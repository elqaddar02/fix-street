@extends('admin.layouts.app')

@section('title', __('admin.cities'))

@section('content')
<div class="space-y-6">

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight">{{ __('admin.cities') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('admin.cities_intro', ['count' => $cities->total()]) }}</p>
        </div>
    </div>

    {{-- Create --}}
    <form method="POST" action="{{ route('admin.cities.store') }}"
          class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
        @csrf
        <div class="min-w-[220px] flex-1">
            <label for="city-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.cities_new') }}</label>
            <input id="city-name" name="name" required
                   placeholder="{{ __('admin.cities_name') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm placeholder:text-slate-400 focus:border-red-500 focus:ring-1 focus:ring-red-500">
        </div>
        <div>
            <label for="city-active" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.status') }}</label>
            <select id="city-active" name="active"
                    class="rounded-lg border border-slate-300 ps-3 pe-8 py-2 text-sm focus:border-red-500 focus:ring-1 focus:ring-red-500">
                <option value="1">{{ __('admin.active') }}</option>
                <option value="0">{{ __('admin.inactive') }}</option>
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-red-700">
            {{ __('admin.add') }}
        </button>
        @error('name')
            <p class="w-full text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </form>

    {{-- List --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="relative overflow-x-auto">
            {{-- Below md the rows stack into cards, so Edit and Delete are never off-screen. --}}
            <table class="block min-w-full text-start md:table">
                <thead class="hidden md:table-header-group">
                    <tr class="border-b border-slate-200 bg-slate-50/80">
                        <th scope="col" class="px-6 py-3 text-start text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.name') }}</th>
                        <th scope="col" class="px-6 py-3 text-start text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.reports') }}</th>
                        <th scope="col" class="px-6 py-3 text-start text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.status') }}</th>
                        <th scope="col" class="px-6 py-3 text-end text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="block divide-y divide-slate-100 md:table-row-group">
                    @forelse($cities as $city)
                        <tr class="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-2 px-4 py-3 transition-colors hover:bg-slate-50/60 md:table-row md:p-0">
                            <td class="order-1 min-w-0 md:order-none md:px-6 md:py-3.5">
                                <span class="block text-sm font-medium">{{ $city->name }}</span>
                                <a href="{{ route('admin.cities.places', $city) }}" @class(['text-xs font-medium hover:underline', 'text-red-700' => $city->districts_count, 'text-slate-400 hover:text-slate-700' => ! $city->districts_count])>
                                    {{ $city->districts_count ? __('admin.districts_count', ['count' => $city->districts_count]) : __('admin.districts_add') }}
                                </a>
                            </td>
                            <td class="order-3 text-xs tabular-nums text-slate-500 md:order-none md:px-6 md:py-3.5 md:text-sm md:text-slate-600"><span class="md:hidden">{{ __('admin.reports_count', ['count' => $city->reports_count]) }}</span><span class="hidden md:inline">{{ $city->reports_count }}</span></td>
                            <td class="order-4 justify-self-end md:order-none md:px-6 md:py-3.5">
                                <x-admin.status-toggle
                                    :action="route('admin.cities.updateStatus', $city)"
                                    :active="(bool) $city->active"
                                    :label="$city->name"
                                    feminine />
                            </td>
                            <td class="order-2 md:order-none md:px-6 md:py-3.5">
                                <div class="-me-2 flex items-center justify-end gap-1 md:me-0">
                                    <a href="{{ route('admin.cities.edit', $city) }}"
                                       class="rounded-lg p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700"
                                       title="{{ __('admin.edit') }}">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span class="sr-only">{{ __('admin.edit_name', ['name' => $city->name]) }}</span>
                                    </a>
                                    {{-- A city in use can't be deleted (its reports would go with it): deactivate it instead. --}}
                                    @if($city->reports_count > 0)
                                        <span class="cursor-not-allowed rounded-lg p-2 text-slate-200" title="{{ __('admin.city_in_use', ['count' => $city->reports_count]) }}">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </span>
                                    @else
                                        <form action="{{ route('admin.cities.destroy', $city) }}" method="POST"
                                              onsubmit="return confirm(@js(__('admin.confirm_delete_city', ['name' => $city->name])))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg p-2 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600"
                                                    title="{{ __('admin.delete') }}">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span class="sr-only">{{ __('admin.delete_name', ['name' => $city->name]) }}</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="block md:table-row">
                            <td colspan="4" class="block md:table-cell px-6 py-16 text-center">
                                <p class="text-sm font-medium text-slate-600">{{ __('admin.cities_empty') }}</p>
                                <p class="mt-1 text-sm text-slate-400">{{ __('admin.cities_empty_hint') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($cities->hasPages())
            <div class="border-t border-slate-200 px-6 py-3">
                {{ $cities->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
