@extends('layouts.base')
@section('body','gate')
@section('body-content')
<main class="paper gate-card">
<img src="{{ asset('assets/flower-0.svg') }}" alt="" width="85">
<h1>A private invitation</h1>
<form method="post" action="{{ route('access') }}">@csrf
<label>Invitation password<input name="password" type="password" required></label>
@if($settings->password_hint)<p>{{ $settings->password_hint }}</p>@endif
@error('password')<p class="error">{{ $message }}</p>@enderror
<button class="primary">Unlock invitation ♡</button></form>
</main>
@endsection