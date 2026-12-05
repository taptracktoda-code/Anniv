@extends('layouts.base')
@section('body','gate')
@section('body-content')
<main class="paper gate-card"><img src="{{ asset('assets/flower-0.svg') }}" alt="" width="85"><h1>{{ $message }}</h1></main>
@endsection