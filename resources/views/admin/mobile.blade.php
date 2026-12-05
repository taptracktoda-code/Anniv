@extends('admin.layout')
@section('admin')
<h1>Mobile preview</h1>
<iframe class="phone-preview" title="Anniversary website mobile preview" src="{{ route('admin.preview') }}"></iframe>
@endsection