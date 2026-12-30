@extends('layouts.app')

@section('title', 'Add Contact')

@section('content_header')
<h1 class="page-title">Add Marketing Contact</h1>
@endsection

@section('content')

@include('admin_panel.marketing.contacts._form', ['action' => route('marketing.contacts.store'), 'method' => 'POST', 'contact' => null])

@endsection
