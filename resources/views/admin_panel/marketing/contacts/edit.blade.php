@extends('layouts.app')

@section('title', 'Edit Contact')

@section('content_header')
<h1 class="page-title">Edit Marketing Contact</h1>
@endsection

@section('content')

@include('admin_panel.marketing.contacts._form', ['action' => route('marketing.contacts.update', $contact->id), 'method' => 'PUT', 'contact' => $contact])

@endsection
