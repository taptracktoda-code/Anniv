@extends('admin.layout')
@section('admin')
<h1>Feature visibility</h1>
<form class="editor" method="post" x-data="featureEditor" @change="changed = true">@csrf @method('PUT')
@foreach(config('anniversary.features') as $key=>$name)
<label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked($content->enabled($settings,$key))> {{ $name }}</label>
@endforeach
<a href="{{ route('admin.index','settings') }}">Website password and publication settings</a>
<p x-show="changed" x-cloak role="status">You have unsaved feature settings.</p>
<button class="primary">Save features</button>
</form>
@endsection