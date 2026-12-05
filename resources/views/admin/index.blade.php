@extends('admin.layout')
@section('admin')
<div class="split"><h1>{{ $label($module) }}</h1><a class="button primary" href="{{ route('admin.create',$module) }}">Add item</a></div>
@php($sortable = $records->count() > 1 && isset(config('anniversary.modules')[$module]['fields']['display_order']))
@if($sortable)<form method="post" action="{{ route('admin.reorder',$module) }}" data-sortable>@csrf @endif
<div class="record-list" @if($sortable) data-sort-items @endif>
@forelse($records as $record)
<article class="split" @if($sortable) data-sort-item draggable="true" @endif><div>
@if($sortable)<input type="hidden" name="order[]" value="{{ $record->id }}">@endif
<strong>{{ $record->title ?? str($record->message)->limit(95) }}</strong><div>{{ $record->is_published ? 'Published' : 'Draft' }} @if(isset($record->display_order))· Order {{ $record->display_order }}@endif</div></div>
<div class="record-actions">
@if($sortable)<button type="button" data-move="-1" aria-label="Move item up">↑</button><button type="button" data-move="1" aria-label="Move item down">↓</button>@endif
<a href="{{ route('admin.edit',[$module,$record->id]) }}">Edit</a></div></article>
@empty
<p>Add your first item to start personalizing this part of the invitation.</p>
@endforelse
</div>
@if($sortable)<button type="submit" class="primary">Save display order</button></form>@endif
{{ $records->links() }}
@endsection