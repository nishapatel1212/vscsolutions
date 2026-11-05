@extends('layouts.app')

@section('title', 'Edit Automation Rule')

@section('content_header')
<div>
    <h1 class="page-title">Edit Automation Rule</h1>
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

<form action="{{ route('settings.automation-rules.update', $rule->id) }}" method="POST">
    @csrf
    @method('PUT')
    @include('admin_panel.settings.automation_rules._form', ['rule' => $rule])
</form>

@endsection
