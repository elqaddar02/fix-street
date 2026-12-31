<x-app-layout :title="__('errors.not_found_title') . ' - Madinup'">
    <div class="mx-auto max-w-3xl px-4 py-16 text-center sm:px-6 lg:px-8">
        <p class="text-sm font-semibold text-red-700">404</p>
        <h1 class="mt-3 text-2xl font-semibold tracking-tight text-gray-900">{{ __('errors.not_found_title') }}</h1>
        <p class="mt-2 text-sm text-gray-500">{{ __('errors.not_found_text') }}</p>

        <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('home') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-red-700">
                {{ __('errors.back_home') }}
            </a>
            <a href="{{ route('reports.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition-colors hover:bg-gray-50">
                {{ __('nav.all_reports') }}
            </a>
        </div>
    </div>
</x-app-layout>
