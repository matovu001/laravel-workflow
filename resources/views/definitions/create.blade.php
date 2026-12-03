@extends('workflow::layout')

@section('content')
<h1 class="mb-6 text-2xl font-semibold tracking-tight">Create workflow</h1>
<form method="POST" action="{{ route('workflow.ui.store') }}">
    @csrf
    @include('workflow::definitions._form')
</form>
@endsection
