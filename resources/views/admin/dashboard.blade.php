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
<a class="button" href="#date-invitation">Edit date invitation</a>
<a class="button" href="{{ route('admin.preview') }}">Preview website</a>
<a class="button" href="{{ route('admin.preview',['mobile'=>1]) }}">Mobile preview</a>
</div>
<section id="date-invitation" aria-labelledby="date-invitation-heading">
<h2 id="date-invitation-heading">Date invitation</h2>
<p>Leave a field blank to use its default text.</p>
<form class="editor" method="post" action="{{ route('admin.date-invitation.update') }}">
@csrf @method('PUT')
@foreach(['title'=>['Menu title',80], 'question'=>['Invitation question',300], 'yes_label'=>['Yes button',24], 'no_label'=>['No button',24], 'confirmation'=>['Confirmation message',300]] as $key => [$fieldLabel, $max])
<label>{{ $fieldLabel }}<input type="text" name="{{ $key }}" maxlength="{{ $max }}" value="{{ old($key, $settings->date_invitation[$key] ?? '') }}" placeholder="{{ config('anniversary.date_invitation.'.$key) }}"></label>
@endforeach
<button type="submit" class="primary">Save date invitation</button>
</form>
</section>
@endsection
