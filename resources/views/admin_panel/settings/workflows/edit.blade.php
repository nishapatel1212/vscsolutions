@extends('layouts.app')

@section('title', 'Edit Workflow')

@section('content_header')
<div>
    <h1 class="page-title">Edit Workflow</h1>
</div>
@endsection

@section('content')

@if($errors->any())
    <div class="alert-soft alert-danger mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('settings.workflows.update', $workflow->id) }}" method="POST">
    @csrf
    @method('PUT')
    @include('admin_panel.settings.workflows._form', ['workflow' => $workflow])
</form>

@endsection
