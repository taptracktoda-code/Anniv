@if($record->video_path)
<article class="video-card"><h3>{{ $record->title }}</h3>
<p class="preline">{{ $record->description }}</p>
<video controls preload="none" playsinline data-src="{{ $media('videos',$record,'video_path') }}" @if($record->poster_path)data-poster="{{ $media('videos',$record,'poster_path') }}"@endif></video><p data-media-status role="status"></p>
</article>
@endif