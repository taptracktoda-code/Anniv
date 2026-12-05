@extends('admin.layout')
@section('admin')
<h1>{{ $module === 'settings' ? 'Website settings' : ($record->exists ? 'Edit ' : 'Add to ').$label($module) }}</h1>
<form class="editor" method="post" enctype="multipart/form-data" data-uploader data-session-url="{{ route('invitation.session', absolute: false) }}" data-file-limit="{{ ini_parse_quantity(ini_get('upload_max_filesize')) }}" data-post-limit="{{ ini_parse_quantity(ini_get('post_max_size')) }}" action="{{ $record->exists ? route('admin.update',[$module,$record->id]) : route('admin.store',$module) }}">
@csrf
@if($record->exists)@method('PUT')@endif
@foreach($fields as $field=>$type)
@if($field === 'media_type') @continue @endif
@php
$value = old($field, $record->{$field} ?? ($field === 'timezone' ? 'Asia/Manila' : null));
if ($value instanceof \Carbon\CarbonInterface) $value = $value->copy()->setTimezone(\App\Models\WebsiteSetting::value('timezone') ?? 'Asia/Manila')->format('Y-m-d\TH:i');
if (is_array($value)) $value = json_encode($value, JSON_PRETTY_PRINT);
$text = ['access_password_hash'=>'New website password','audio_path'=>'Audio file','media_path'=>'Photo or video','video_path'=>'Video file','is_published'=>'Published','voice_message_id'=>'Linked voice recording','video_id'=>'Linked video'][$field] ?? str($field)->replace('_',' ')->headline();
@endphp
<label class="field {{ $type === 'bool' ? 'check' : '' }}">
@if($type !== 'bool')<span>{{ $text }}</span>@endif
@if($type === 'bool')
<input type="hidden" name="{{ $field }}" value="0"><input type="checkbox" name="{{ $field }}" value="1" @checked($value ?? in_array($field,['replay_enabled','is_animated','typewriter_enabled']))> {{ $text }}
@elseif(in_array($type,['text','json']))
<textarea rows="5" name="{{ $field }}">{{ $value }}</textarea>
@elseif(isset(\App\Services\MediaStorage::TYPES[$type]))
<input type="file" name="{{ $field }}" accept="{{ match($type){'image'=>'image/jpeg,image/png,image/webp','memory'=>'image/jpeg,image/png,image/webp,video/mp4,video/webm','video'=>'video/mp4,video/webm',default=>'audio/*,.m4a,.webm,.ogg'} }}">
@elseif(str_starts_with($type,'choice:') || in_array($type,['voice','linkedVideo']))
<select name="{{ $field }}"><option value="">Default / none</option>
@foreach(match($type){'voice'=>$voices,'linkedVideo'=>$videos,default=>array_combine($o=explode(',',substr($type,7)),$o)} as $key=>$option)
<option value="{{ $key }}" @selected((string)$value===(string)$key)>{{ $option }}</option>
@endforeach
</select>
@else
<input name="{{ $field }}" type="{{ match($type){'date'=>'date','datetime'=>'datetime-local','secret'=>'password','email'=>'email','url'=>'url','number','seconds','flowers'=>'number',default=>'text'} }}" value="{{ $type === 'secret' ? '' : $value }}" @if($type==='secret') autocomplete="new-password" @endif @if($type==='color') placeholder="#E9B1B7" @endif>
@endif
</label>
@if(isset(\App\Services\MediaStorage::TYPES[$type]))
<div data-file-preview="{{ $field }}">
@if($record->exists && $record->{$field})
@php($url=route('media',[$module,$record->id,$field,'preview'=>1]))
@if($type==='image' || ($type==='memory' && $record->media_type==='image'))<img src="{{ $url }}" alt="Current upload" width="180">
@elseif(in_array($type,['video','memory']))<video controls preload="metadata" width="220" src="{{ $url }}"></video>
@else<audio controls preload="metadata" src="{{ $url }}"></audio>@endif
@endif
</div>
@endif
@endforeach
@if($module === 'memories' && !$record->exists)
<label class="field">More memories (optional)
<input type="file" name="additional_media[]" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm">
</label>
<p>Each additional file becomes its own memory. You can edit its title and caption after saving.</p>
<div data-file-preview="additional_media[]"></div>
@endif
@if($module === 'voice-messages')
<fieldset data-recorder><legend>Record from microphone</legend>
<div class="actions"><button type="button" data-record="start" disabled>Start recording</button><button type="button" data-record="pause" disabled>Pause</button><button type="button" data-record="resume" disabled>Resume</button><button type="button" data-record="stop" disabled>Stop</button><button type="button" data-record="cancel" disabled>Discard</button></div>
<p data-recorder-status role="status">Microphone is off.</p><audio data-record-preview controls hidden></audio><a data-record-download hidden>Download recording</a>
</fieldset>
@endif
<progress data-upload-progress max="100" hidden></progress><p data-upload-status role="status"></p>
<button class="primary">Save changes</button>
</form>
@if($record->exists && $module !== 'settings')
<form class="delete-form" method="post" action="{{ route('admin.delete',[$module,$record->id]) }}" data-confirm="Delete this item?">
@csrf @method('DELETE')<button class="danger">Delete item</button>
</form>
@endif
@endsection