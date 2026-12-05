@extends('layouts.base')
@section('body','admin')
@section('title','Mixtape Studio')
@section('body-content')
<div class="studio">
<aside>
<a class="studio-brand" href="{{ route('admin.dashboard') }}">Mixtape Studio ♡</a>
<nav aria-label="Administration">
<a href="{{ route('admin.dashboard') }}">Overview</a>
@foreach(config('anniversary.modules') as $key => $definition)
<a href="{{ route('admin.index',$key) }}" @if(request()->route('module') === $key) aria-current="page" @endif>{{ $label($key) }}</a>
@endforeach
@foreach(['features','acceptances','profile'] as $key)
<a href="{{ route('admin.'.$key) }}">{{ $label($key) }}</a>
@endforeach
</nav>
<form method="post" action="{{ route('admin.logout') }}">@csrf<button>Sign out</button></form>
</aside>
<main class="studio-main">
@if(session('status'))<p class="alert" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div class="alert error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('admin')
</main>
</div>
@endsection