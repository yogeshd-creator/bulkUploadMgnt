@extends('layouts.app')
@section('content')
    <div class="container">
    <h1>Import Contacts (XML)</h1>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('contacts.import') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="mb-3">
            <label for="xml_file" class="form-label">Choose XML File</label>
            <input type="file" name="xml_file" id="xml_file" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">Import</button>
        <a href="{{ route('contacts.index') }}" class="btn btn-secondary">Back</a>
    </form>
</div>
@endsection
