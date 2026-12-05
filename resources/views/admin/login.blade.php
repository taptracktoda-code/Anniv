@extends('layouts.base')
@section('title','Sign in · Mixtape Studio')
@section('body','gate')
@section('body-content')
<main class="paper gate-card">
<h1>Mixtape Studio</h1>
<form method="post" action="{{ route('login') }}">
@csrf
<label>Email<input type="email" name="email" autocomplete="username" value="{{ old('email') }}" required></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
@error('email')<p class="error">{{ $message }}</p>@enderror
@error('password')<p class="error">{{ $message }}</p>@enderror
<button class="primary">Sign in</button>
</form>
</main>
@endsection