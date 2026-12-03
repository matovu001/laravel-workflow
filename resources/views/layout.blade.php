<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Workflow Builder</title>
    {{-- Tailwind via the Play CDN for a zero-build package UI.
         For production, publish these views (workflow-views) and swap
         this script for your app's compiled Tailwind build. --}}
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-zinc-50 text-zinc-900 antialiased">
    <div class="mx-auto w-full max-w-5xl px-4 py-8">
        <div class="mb-6 flex items-center justify-between">
            <a href="{{ route('workflow.ui.index') }}" class="text-xl font-semibold tracking-tight">Workflow Builder</a>
            <a href="{{ route('workflow.ui.create') }}" class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700">+ New workflow</a>
        </div>

        @if (session('success'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-medium">Please fix:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</body>
</html>
