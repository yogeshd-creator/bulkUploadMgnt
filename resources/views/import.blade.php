@extends('layouts.app')


@section('content')
<h2>Bulk Product Import (CSV)</h2>
<form method="POST" action="{{ route('import.products') }}" enctype="multipart/form-data">
@csrf
<div class="mb-3">
<label for="csv" class="form-label">Select CSV file</label>
<input type="file" name="file" id="csv" class="form-control" required>
</div>
<button type="submit" class="btn btn-primary">Upload & Import</button>
</form>
@endsection