@extends('workflow::layout')

@section('content')
<div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-zinc-50 text-xs uppercase text-zinc-500">
            <tr>
                <th class="px-4 py-3 font-medium">Workflow</th>
                <th class="px-4 py-3 font-medium">Version</th>
                <th class="px-4 py-3 font-medium">Steps</th>
                <th class="px-4 py-3 font-medium">Status</th>
                <th class="px-4 py-3 font-medium">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-100">
            @forelse ($definitions as $definition)
                <tr class="hover:bg-zinc-50">
                    <td class="px-4 py-3">
                        <span class="font-medium">{{ $definition->name }}</span>
                        <span class="block text-xs text-zinc-500">{{ $definition->slug }}</span>
                    </td>
                    <td class="px-4 py-3">v{{ $definition->version }}</td>
                    <td class="px-4 py-3">{{ $definition->steps_count }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $definition->is_active ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : 'bg-zinc-100 text-zinc-600 ring-zinc-200' }}">
                            {{ $definition->is_active ? 'active' : 'inactive' }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap gap-2 text-xs">
                            <a class="rounded-md border border-zinc-300 px-2.5 py-1.5 hover:bg-zinc-100" href="{{ route('workflow.ui.edit', $definition) }}">Edit</a>
                            <form method="POST" action="{{ route('workflow.ui.toggle', $definition) }}">@csrf
                                <button class="rounded-md border border-zinc-300 px-2.5 py-1.5 hover:bg-zinc-100">{{ $definition->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                            <form method="POST" action="{{ route('workflow.ui.duplicate', $definition) }}">@csrf
                                <button class="rounded-md border border-zinc-300 px-2.5 py-1.5 hover:bg-zinc-100" title="Copy as a new version and deactivate this one">New version</button>
                            </form>
                            <form method="POST" action="{{ route('workflow.ui.destroy', $definition) }}" onsubmit="return confirm('Delete this workflow definition and all its steps?')">@csrf @method('DELETE')
                                <button class="rounded-md border border-red-300 px-2.5 py-1.5 text-red-700 hover:bg-red-50">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-zinc-500">No workflows yet. Create your first one.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
