@extends('layouts.app')

@section('content')
<div class="container mt-5">
    <h2>CSV Import</h2>

    {{-- Success / Error Messages --}}
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
            @if(session('summary'))
                <hr>
                <ul>
                    <li>Total: {{ session('summary.total') }}</li>
                    <li>Imported: {{ session('summary.imported') }}</li>
                    <li>Updated: {{ session('summary.updated') }}</li>
                    <li>Invalid: {{ session('summary.invalid') }}</li>
                    <li>Duplicates: {{ session('summary.duplicates') }}</li>
                </ul>
            @endif
        </div>
    @endif

    {{-- CSV Upload Form --}}
    <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="mb-3">
            <label for="csv_file" class="form-label">Choose CSV File</label>
            <input type="file" class="form-control" id="csv_file" name="csv_file" required>
        </div>
        <button type="submit" class="btn btn-primary">Upload & Import</button>
    </form>
</div>
@endsection
