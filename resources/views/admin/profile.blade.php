@extends('admin.layout')
@section('admin')
<h1>Administrator credentials</h1>
<form class="editor" method="post">@csrf @method('PUT')
<label>Email<input type="email" name="email" value="{{ old('email',auth()->user()->email) }}" required></label>
<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>New password<input type="password" name="password" autocomplete="new-password"></label>
<label>Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password"></label>
<button class="primary">Update credentials</button>
</form>
@endsection