@extends('layouts.app')

@section('title', 'Import Contacts (CSV)')

@section('content_header')
<h1 class="page-title">Import Contacts (CSV)</h1>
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

<div class="panel">
    <div class="p-4">
        <p class="text-muted">Upload a CSV file. The first row must be column headers — you'll map them to fields on the next step.</p>
        <form action="{{ route('marketing.contacts.importCsvPreview') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
                <input type="file" name="csv_file" class="form-control" accept=".csv,text/csv" required>
            </div>
            <button type="submit" class="btn btn-gold">Continue</button>
            <a href="{{ route('marketing.contacts.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

@endsection
