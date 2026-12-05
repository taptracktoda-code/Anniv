@extends('admin.layout')
@section('admin')
<h1>Invitation acceptances</h1>
<p>{{ $records->total() }} unique acceptances</p>
<div class="record-list">
@forelse($records as $record)
<article><strong>{{ $record->invitation->title }}</strong><p>{{ $record->accepted_at->setTimezone(\App\Models\WebsiteSetting::value('timezone') ?? 'Asia/Manila')->format('M j, Y · g:i A T') }}</p>@if($record->notification_sent_at)<p>Email sent</p>@endif</article>
@empty
<p>Your invitation has yet to be accepted.</p>
@endforelse
</div>
{{ $records->links() }}
@if($records->total())
<form class="delete-form" method="post" data-confirm="Reset all acceptance records?">@csrf @method('DELETE')<button class="danger">Reset acceptances</button></form>
@endif
@endsection