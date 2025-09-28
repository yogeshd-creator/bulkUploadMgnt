@extends('layouts.app')
@section('content')
<h1>Edit Contact</h1>

@if ($errors->any())
    <div style="color: red;">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('contacts.update', $contact->id) }}" method="POST">
    @csrf
    @method('PUT')

    <label for="name">Name:</label><br>
    <input type="text" name="name" id="name" value="{{ old('name', $contact->name) }}" required><br><br>

    <label for="phone">Phone:</label><br>
    <input type="text" name="phone" id="phone" value="{{ old('phone', $contact->phone) }}"><br><br>

    <button type="submit" class="btn btn-primary">Update Contact</button>
    <a href="{{ route('contacts.index') }}" class="btn btn-secondary">Back</a>
</form>
@endsection
