@extends('workflow::layout')

@section('content')
<h1 class="mb-2 text-2xl font-semibold tracking-tight">Edit workflow</h1>
<p class="mb-6 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
    Careful: editing changes this version for future runs. For a workflow that already has runs,
    use <strong>New version</strong> on the list page instead — runs keep the version they started with.
</p>
<form method="POST" action="{{ route('workflow.ui.update', $definition) }}">
    @csrf
    @method('PUT')
    @include('workflow::definitions._form')
</form>
@endsection
