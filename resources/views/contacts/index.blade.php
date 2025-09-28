@extends('layouts.app')
@section('content')
<div class="container">
        <h1>Contacts</h1>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <a href="{{ route('contacts.create') }}" class="btn btn-primary mb-3">Add Contact</a>
        <a href="{{ route('contacts.import.form') }}" class="btn btn-success mb-3">Import Contacts</a>


        <table class="table table-bordered">
            <thead>
            <tr>
                <th>Name</th>
                <th>Phone</th>
                <th width="200px">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($contacts as $contact)
                <tr>
                    <td>{{ $contact->name }}</td>
                    <td>{{ $contact->phone }}</td>
                    <td>
                        <a href="{{ route('contacts.edit', $contact) }}" class="btn btn-primary btn-sm">Update</a>
                        <a href="{{ route('contacts.show', $contact) }}" class="btn btn-warning btn-sm">Show</a>
                        <form action="{{ route('contacts.destroy', $contact) }}" method="POST" style="display:inline-block;">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger btn-sm" onclick="return confirm('Delete this contact?')">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3">No contacts found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
