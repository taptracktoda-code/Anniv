@extends('admin.layout')
@section('admin')
<h1>Overview</h1>
<p>{{ $settings->is_published && !$settings->is_maintenance ? 'Website published' : 'Website offline' }}</p>
<div class="stats">
@foreach($counts as $key => $count)
<a href="{{ route('admin.index',$key) }}"><strong>{{ $count }}</strong>{{ $label($key) }}</a>
@endforeach
</div>
<p>{{ $latest ? 'Last accepted '.$latest->accepted_at->setTimezone($settings->timezone ?? 'Asia/Manila')->format('M j, Y · g:i A T') : 'No acceptances yet' }}</p>
<div class="actions">
@foreach(['songs'=>'Upload song','voice-messages'=>'Upload voice message','memories'=>'Add memory','love-letters'=>'Write love letter'] as $key=>$text)
<a class="button" href="{{ route('admin.create',$key) }}">{{ $text }}</a>
@endforeach
<a class="button" href="{{ route('admin.index','invitations') }}">Edit invitation</a>
<a class="button" href="{{ route('admin.preview') }}">Preview website</a>
<a class="button" href="{{ route('admin.preview',['mobile'=>1]) }}">Mobile preview</a>
</div>
@endsection