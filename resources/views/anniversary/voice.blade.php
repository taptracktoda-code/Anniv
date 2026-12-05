@if($record->audio_path)
<article class="voice-card" data-voice-card>
<h3>{{ $record->title }}</h3>
@if($record->cover_image_path)<img data-src="{{ $media('voice-messages',$record,'cover_image_path') }}" loading="lazy" alt="" width="96">@endif
<p class="preline">{{ $record->description }}</p>
<div class="waveform" aria-hidden="true">@for($j=0;$j<24;$j++)<i style="--n:{{ $j }};--height:{{ 15+($j*17)%70 }}%"></i>@endfor</div>
<audio controls preload="none" data-voice data-src="{{ $media('voice-messages',$record,'audio_path') }}"></audio>
<label class="voice-volume">Volume<input type="range" aria-label="Voice volume" data-voice-volume min="0" max="1" step=".05" value=".8"></label><button type="button" data-replay-voice>Replay recording</button><p data-media-status role="status"></p>
@if($record->transcript)<details><summary>Read transcript</summary><p class="preline">{{ $record->transcript }}</p></details>@endif
@if($record->message_after_playback)<p class="handwritten preline" data-after-voice hidden>{{ $record->message_after_playback }}</p>@endif
</article>
@endif