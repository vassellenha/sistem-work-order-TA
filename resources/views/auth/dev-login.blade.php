@extends('layouts.portal')

@section('title', $isAdminPortal ? 'Masuk Administrator' : 'Masuk')

@section('content')
<main class="flex min-h-screen flex-col items-center justify-center px-5 py-12">
    <div class="w-full max-w-[380px]">
        <div class="mb-9 flex flex-col items-center gap-3 text-center">
            @include('partials.brand-lockup', ['size' => 'lg'])
            <p class="text-sm text-gray-500 dark:text-ink-2">Rangka kerja layanan TI yang tepat waktu.</p>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-7 dark:border-edge dark:bg-panel-1">
            <h1 class="text-lg font-semibold text-gray-900 dark:text-ink-1">
                {{ $isAdminPortal ? 'Masuk sebagai Administrator' : 'Masuk' }}
            </h1>

            @if ($errors->any())
                <p role="alert" class="mt-4 text-sm text-red-700 dark:text-bad-text">
                    {{ $errors->first() }}
                </p>
            @endif

            <form method="POST" action="{{ $action }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-ink-2">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        class="mt-1.5 block h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 dark:border-edge-strong dark:bg-panel-2 dark:text-ink-1 dark:focus:border-accent dark:focus:ring-accent"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 dark:text-ink-2">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        @if (config('helpdesk.demo_password')) required @endif
                        class="mt-1.5 block h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 dark:border-edge-strong dark:bg-panel-2 dark:text-ink-1 dark:focus:border-accent dark:focus:ring-accent"
                    >
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-ink-2">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-gray-300 text-blue-600 dark:border-edge-strong">
                    Ingat saya
                </label>

                <button
                    type="submit"
                    class="h-10 w-full rounded-md bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700 dark:bg-accent dark:text-panel-0 dark:hover:bg-accent-icon"
                >
                    Masuk
                </button>
            </form>
        </div>
    </div>
</main>
@endsection
