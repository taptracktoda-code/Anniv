@extends('layouts.base')
@section('title',$settings->website_title ?? 'A Mixtape for You')
@section('icon',$settings->favicon_path ? route('media',['settings',$settings->id,'favicon_path','preview'=>(int)$preview]) : asset('assets/flower-0.svg'))
@section('body','recipient')
@section('body-content')
@php
$media = fn ($type,$record,$field) => route('media',[$type,$record->id,$field,'preview'=>(int)$preview]);
$voice = fn ($id) => $records['voice-messages']->firstWhere('id',$id);
$tz = $settings->timezone ?? 'Asia/Manila';
$start = $features['counter'] && $settings->relationship_start_date && $settings->relationship_start_date <= now($tz)->toDateString() ? $settings->relationship_start_date : null;
$person = $invitation->recipient_name ?: $settings->recipient_name;
$dateCopy = array_replace(config('anniversary.date_invitation'), $settings->date_invitation ?? []);
$dateQuestion = $settings->date_invitation['question'] ?? (($person ? $person.', ' : '').$dateCopy['question']);
$songs = $records['songs']->filter(fn($song) => $song->audio_path)->values();
$voices = $records['voice-messages']->filter(fn($voice) => $voice->audio_path && $voice->unlock_condition !== 'gift');
$sections = [
'love-letters'=>'Personal Love Letter','voice-messages'=>'My Recorded Voice','memories'=>'Our Memories','counter'=>'Our Relationship Counter',
'love-reasons'=>'Reasons Why I Love You','bouquets'=>'Flowers for You','videos'=>'Personal Video',
'date-invitation'=>$dateCopy['title'],'final-surprises'=>'Final Mystery Gift'
];
$sections = array_filter($sections, fn($key) => match($key) {'counter'=>(bool)$start,'voice-messages'=>$voices->isNotEmpty(),'date-invitation'=>$features[$key],default=>$records[$key]->isNotEmpty()}, ARRAY_FILTER_USE_KEY);
@endphp
<div id="experience" data-accept="{{ route('accept') }}" data-session-url="{{ route('invitation.session') }}" data-revision-url="{{ route('invitation.revision') }}" data-revision="{{ $revision }}" data-accepted="{{ (int) $accepted }}" data-replay="{{ route('replay') }}" data-invitation="{{ $invitation->id }}" data-preview="{{ (int)$preview }}" data-bloom="{{ (int)$features['bloom'] }}" data-autoplay="{{ (int)$features['autoplay'] }}" data-autonext="{{ (int)$features['autonext'] }}" data-resume="{{ (int)$features['resume'] }}" data-duration="{{ $invitation->transition_duration ?? 8 }}" data-assets="{{ asset('assets') }}"
style="@foreach(['cream','pink','sage','forest','plum','gold'] as $color) @if($settings->{$color}) --{{ $color }}:{{ $settings->{$color} }}; @endif @endforeach">
@if($preview)<a href="{{ route('admin.dashboard') }}" class="preview-banner">← Back to Mixtape Studio</a>@endif
<noscript><p class="no-script">Enable JavaScript to open your invitation and play its media.</p></noscript>
<section class="loading" hidden data-loading role="status"><img width="76" src="{{ asset('assets/flower-0.svg') }}" alt=""><p>Preparing something special for you...</p><progress max="4" value="0"></progress></section>
<main class="entry" data-entry>
<div class="entry-frame" aria-hidden="true"></div>
<header class="entry-heading">
<div class="ornament" aria-hidden="true">✧ ── ♡ ── ✧</div>
<h1>{{ $settings->website_title }}</h1>
<p>{{ $settings->website_subtitle }}</p>
</header>
<div class="envelope-stage">
<button type="button" class="envelope {{ $invitation->envelope_design === 'rose' ? 'rose' : '' }}" data-envelope disabled aria-expanded="false" aria-controls="invitation-card">
<span class="envelope-base"></span>
@if($invitation->envelope_image)<img class="envelope-upload" src="{{ $media('invitations',$invitation,'envelope_image') }}" alt="">@endif
<span class="envelope-fold"></span><span class="envelope-flap"></span>
<span class="flower-cluster cluster-left"><img src="{{ asset('assets/flower-1.svg') }}" alt=""><img src="{{ asset('assets/flower-0.svg') }}" alt=""><img src="{{ asset('assets/flower-2.svg') }}" alt=""></span>
<span class="flower-cluster cluster-right"><img src="{{ asset('assets/flower-2.svg') }}" alt=""><img src="{{ asset('assets/flower-0.svg') }}" alt=""></span>
<span class="wax" aria-hidden="true">♡</span><span class="address">For {{ $person ?: 'you' }}</span>
<span class="open-caption">{{ $invitation->opening_text ?? 'Tap to Open' }}</span>
</button>
<article id="invitation-card" data-invitation-card class="paper invitation" hidden>
<span class="ornament" aria-hidden="true">❦</span><h2>{{ $invitation->title }}</h2>
@if($person)<p class="handwritten">For {{ $person }}</p>@endif
<p class="preline">{{ $invitation->message }}</p>
<button type="button" class="primary" data-accept-button>{{ $invitation->accept_button_text ?? 'Accept Invitation ♡' }}</button>
<p data-accept-error class="error" role="alert"></p>
</article>
</div>
@if($settings->sender_name)<p class="entry-signature">With love, {{ $settings->sender_name }}</p>@endif
</main>
<div class="bloom" hidden data-bloom-layer aria-label="Blooming flowers"><div data-bloom-flowers aria-hidden="true"></div><button type="button" data-skip-bloom>Skip animation</button></div>
<section class="room" data-room hidden>
@if($settings->background_path)<img class="room-background" data-src="{{ $media('settings',$settings,'background_path') }}" alt="">@endif
@if($features['petals'])<div class="petals" aria-hidden="true">@for($i=0;$i<8;$i++)<i style="--i:{{ $i }}"></i>@endfor</div>@endif
<div class="room-content">
<header class="room-heading"><h2>{{ $settings->website_title }}</h2>@if($settings->welcome_message)<p>{{ $settings->welcome_message }}</p>@endif</header>
<div class="room-grid">
@if($songs->isNotEmpty())
<article class="paper player" data-player>
<h2>Songs for you</h2>
<svg class="cassette" viewBox="0 0 360 217" role="img" aria-label="Illustrated sage-green cassette tape">
<rect x="4" y="4" width="352" height="209" rx="18" fill="#a3ad8a" stroke="#465245" stroke-width="3"/>
<rect x="19" y="22" width="322" height="137" rx="12" fill="#ece5d0" stroke="#52644c"/>
<path d="M20 52h320M20 136h320" stroke="#cc9095" stroke-width="10"/>
<rect x="82" y="69" width="196" height="58" rx="26" fill="#403d32"/><rect x="146" y="82" width="68" height="32" rx="6" fill="#9c8b6b"/>
<g class="reel left-reel"><circle cx="113" cy="98" r="21" fill="#f2e5cf"/><path d="M113 80v36m-16-27 32 18m-32 0 32-18" stroke="#665749" stroke-width="5"/><circle cx="113" cy="98" r="8" fill="#403d32"/></g>
<g class="reel right-reel"><circle cx="247" cy="98" r="21" fill="#f2e5cf"/><path d="M247 80v36m-16-27 32 18m-32 0 32-18" stroke="#665749" stroke-width="5"/><circle cx="247" cy="98" r="8" fill="#403d32"/></g>
<path d="M81 207l15-42h168l15 42z" fill="#849274" stroke="#52644c"/>
<circle cx="119" cy="190" r="6" fill="#4f5a4a"/><circle cx="241" cy="190" r="6" fill="#4f5a4a"/>
<text x="180" y="45" text-anchor="middle" fill="#43343a" font-family="Georgia" font-size="13" letter-spacing="4">SIDE A · FOR YOU</text>
</svg>
<audio data-music preload="none"></audio>
<div class="song-info"><img data-song-cover alt="" hidden><div><h3 data-song-title>{{ $songs[0]->title }}</h3><p data-song-artist>{{ $songs[0]->artist }}</p></div></div>
<div class="transport"><button type="button" data-shuffle aria-pressed="false">Shuffle</button><button type="button" data-prev aria-label="Previous song">⏮</button><button type="button" data-play class="primary" aria-label="Play song">▶</button><button type="button" data-next aria-label="Next song">⏭</button><button type="button" data-repeat aria-pressed="false">Repeat</button></div>
<input aria-label="Playback position" type="range" min="0" max="0" step="0.1" value="0" data-seek>
<div class="split time"><span data-current>0:00</span><span data-total>0:00</span></div>
<div class="volume"><button type="button" data-mute aria-pressed="false">Mute</button><input aria-label="Music volume" data-volume type="range" min="0" max="1" step=".05" value=".8"></div>
<p class="handwritten preline" data-dedication>{{ $songs[0]->dedication }}</p><a data-song-video hidden target="_blank" rel="noopener noreferrer">Watch music video</a>
<p data-player-status class="error" role="status"></p>
<ol class="playlist">
@foreach($songs as $song)
<li><button type="button" data-track data-src="{{ $media('songs',$song,'audio_path') }}" data-title="{{ $song->title }}" data-artist="{{ $song->artist }}" data-dedication="{{ $song->dedication }}" data-cover="{{ $song->cover_image_path ? $media('songs',$song,'cover_image_path') : '' }}" data-video="{{ $song->video_url }}"><span>{{ $song->title }}</span><small>{{ $song->artist }}</small></button></li>
@endforeach
</ol>
</article>
@endif
<div class="liner-stack">
@foreach($records['liner-notes'] as $note)
<article class="paper liner"><img src="{{ asset('assets/flower-1.svg') }}" alt="" width="70"><h2>{{ $note->title }}</h2><p class="preline">{{ $note->message }}</p><p class="handwritten">{{ $note->signature }}</p></article>
@endforeach
</div>
</div>
@if($settings->footer_message)<footer>{{ $settings->footer_message }}</footer>@endif
</div>
@if($sections)
<button type="button" class="surprise-trigger" data-show-surprises>There's more here ♡</button>
<dialog class="surprises paper" data-surprises aria-labelledby="surprises-title">
<div class="split"><h2 id="surprises-title">Little surprises</h2><button type="button" data-close-surprises aria-label="Close surprises">✕</button></div>
<div class="surprise-links" data-surprise-menu>
@foreach($sections as $key=>$name)<button type="button" data-open-panel="{{ $key }}">{{ $name }} <span aria-hidden="true">♡</span></button>@endforeach
</div>
<button type="button" data-back-menu hidden>All surprises</button>
@foreach($sections as $key=>$name)
<section data-panel="{{ $key }}" hidden>
@if($key==='counter')
<h3>{{ $settings->counter_heading ?? 'Every second with you is worth remembering.' }}</h3>
<div class="counter" data-counter="{{ $start }}" data-timezone="{{ $tz }}">@foreach(['Years','Months','Days','Hours','Minutes','Seconds'] as $unit)<div><strong>0</strong><span>{{ $unit }}</span></div>@endforeach</div>
@elseif($key==='voice-messages')
<div class="voice-intro"><h3>A Little Message From Me</h3><p>Put on your earphones, my love. There's something I want you to hear.</p></div>
@foreach($voices as $record)
<details class="sealed"><summary><span class="mini-envelope" aria-hidden="true"></span>{{ $record->category ? $record->category.' · ' : '' }}Something I Want You to Hear</summary>
@include('anniversary.voice',['record'=>$record])
</details>
@endforeach
@elseif($key==='love-letters')
@foreach($records[$key] as $record)
<article class="letter"><button type="button" class="seal-button" data-letter-open aria-expanded="false"><span class="mini-envelope" aria-hidden="true"></span>{{ $record->title }}</button>
<div class="letter-sheet" hidden>
@if($record->letter_date)<time>{{ $record->letter_date }}</time>@endif
<h3>{{ $record->title }}</h3><p class="handwritten preline" data-letter-text="{{ $record->content }}" data-typewriter="{{ (int)$record->typewriter_enabled }}"></p><p class="handwritten">{{ $record->signature }}</p>
@if($record->typewriter_enabled)<button type="button" data-skip-letter>Show full letter</button>@endif
<button type="button" data-reread>Reseal letter</button>
@if(($linked = $voice($record->voice_message_id)) && $linked->unlock_condition !== 'gift') @include('anniversary.voice',['record'=>$linked]) @endif
</div>
</article>
@endforeach
@elseif($key==='memories')
<h3>Our Memories</h3><div class="scrapbook" tabindex="0" aria-label="Swipe to browse memories">
@foreach($records[$key] as $record)
<figure class="polaroid">
@if($record->media_type==='image')
<button type="button" class="photo-button" data-enlarge="{{ $media('memories',$record,'media_path') }}" aria-label="Enlarge {{ $record->title }}"><img loading="lazy" data-src="{{ $media('memories',$record,$record->thumbnail_path ? 'thumbnail_path' : 'media_path') }}" alt="{{ $record->title }}"></button>
@else
<video controls preload="none" playsinline data-src="{{ $media('memories',$record,'media_path') }}" @if($record->thumbnail_path)data-poster="{{ $media('memories',$record,'thumbnail_path') }}"@endif></video>
@endif
<figcaption><strong>{{ $record->title }}</strong> @if($record->memory_date)<time>{{ $record->memory_date }}</time>@endif<p class="preline">{{ $record->caption }}</p></figcaption>
</figure>
@endforeach
</div><div class="photo-lightbox" data-lightbox hidden><button type="button" data-close-photo>Close photo</button><img alt=""></div>
@elseif($key==='love-reasons')
<h3>Reasons Why I Love You</h3>
<p data-reason-count role="status">0 / {{ $records[$key]->count() }} discovered</p>
<div class="reasons">@foreach($records[$key] as $record)<button type="button" data-reason aria-pressed="false"><span aria-hidden="true">♥</span><span hidden>{{ $record->message }}</span><span class="sr-only">Reveal reason {{ $loop->iteration }}</span></button>@endforeach</div><button type="button" data-reset-reasons>Reset hearts</button>
@elseif($key==='bouquets')
@foreach($records[$key] as $record)
<article class="bouquet-card">
<h3>{{ $record->title }}</h3>
@php($theme=match($record->flower_type){'Roses'=>0,'Peonies'=>1,'Pink tulips'=>2,'Sunflowers'=>3,'Lilies'=>4,default=>null})
<div class="bouquet {{ $record->is_animated ? 'animated' : '' }}" data-bouquet style="--ribbon:{{ $record->ribbon_color ?: '#E9B1B7' }};--flower-color:{{ $record->flower_color ?: 'transparent' }};--bouquet-time:{{ min(4,max(.5,(float)($record->animation_settings['duration'] ?? 1.3))) }}s">
@for($i=0;$i<($count=$record->flower_quantity ?: 7);$i++)
<span class="stem" style="--i:{{ $i }};--spread:{{ ($i-($count-1)/2)*(85/max(1,$count-1)) }}deg;--length:{{ 112+($i%3)*15 }}px"><img src="{{ asset('assets/flower-'.($theme ?? $i%3).'.svg') }}" alt=""></span>
@endfor
<div class="wrap"></div><div class="bow" aria-hidden="true">∞</div></div>
<p class="handwritten preline">{{ $record->greeting_message }}</p>
@if($record->is_animated)<button type="button" data-replay-bouquet>Replay bloom</button>@endif
@if(($linked=$voice($record->voice_message_id)) && $linked->unlock_condition !== 'gift') @include('anniversary.voice',['record'=>$linked]) @endif
</article>
@endforeach
@elseif($key==='videos')
@foreach($records[$key] as $record) @include('anniversary.video',['record'=>$record]) @endforeach
@elseif($key==='date-invitation')
<article class="date-invitation" data-date-invitation="{{ route('date-rsvp') }}">
<h3>{{ $dateQuestion }}</h3>
<div class="date-invitation-actions" data-date-actions @if($dateAccepted) hidden @endif>
<button type="button" class="primary" data-date-yes>{{ $dateCopy['yes_label'] }}</button>
<button type="button" data-date-no aria-disabled="true" tabindex="-1">{{ $dateCopy['no_label'] }}</button>
</div>
<p class="error" data-date-error role="status"></p>
<p class="handwritten" data-date-reply tabindex="-1" @unless($dateAccepted) hidden @endunless>{{ $dateCopy['confirmation'] }}</p>
</article>
@elseif($key==='final-surprises')
@foreach($records[$key] as $record)
<article class="gift-card">
<h3>{{ $record->title }}</h3>
<div class="gift {{ $record->gift_design === 'sage' ? 'sage' : '' }} {{ $record->is_animated ? 'animated' : '' }}" aria-hidden="true"><span class="gift-lid"></span><span class="gift-ribbon">∞</span></div>
@if($record->gift_image_path)<img class="gift-image" data-src="{{ $media($key,$record,'gift_image_path') }}" alt="">@endif
<button type="button" class="primary" data-open-gift="{{ route('gift',$record->id) }}">Open My Gift ♡</button><p data-gift-error class="error" role="status"></p>
<div class="gift-content" hidden>
<div aria-hidden="true" class="gift-confetti">@for($i=0;$i<7;$i++)<span style="--x:{{ ($i-3)*28 }}px;--delay:{{ $i*.045 }}s">{{ $i%2 ? '♡' : '❀' }}</span>@endfor</div><p class="preline">{{ $record->message }}</p>
@if($record->date_location || $record->scheduled_date || $record->dress_code)
<div class="date-card"><strong>Our anniversary date</strong>@if($record->date_location)<p>{{ $record->date_location }}</p>@endif
@if($record->scheduled_date)<p>{{ \Illuminate\Support\Carbon::parse($record->scheduled_date,'UTC')->setTimezone($tz)->format('F j, Y · g:i A T') }}</p>@endif
@if($record->dress_code)<p>Dress code {{ $record->dress_code }}</p>@endif</div>
@endif
<p class="handwritten preline">{{ $record->final_promise }}</p>
@if(($linked=$voice($record->voice_message_id)) && ($preview || $linked->unlock_condition !== 'gift'))
@include('anniversary.voice',['record'=>$linked])
@else
<div data-locked-voice></div>
@endif
@if($linked=$records['videos']->firstWhere('id',$record->video_id)) @include('anniversary.video',['record'=>$linked]) @endif
@if($record->replay_enabled)<button type="button" data-replay-experience>Replay the experience</button>@endif
</div>
</article>
@endforeach
@endif
</section>
@endforeach
</dialog>
@endif
</section>
</div>
@endsection
