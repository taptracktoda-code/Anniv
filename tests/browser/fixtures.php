<?php

use App\Models\FinalSurprise;
use App\Models\LoveLetter;
use App\Models\LoveReason;
use App\Models\Memory;
use App\Models\Song;
use App\Models\User;
use App\Models\VoiceMessage;
use App\Models\WebsiteSetting;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite'
    || ! str_ends_with((string) getenv('DB_DATABASE'), 'browser.sqlite')
    || ! str_ends_with((string) getenv('ANNIVERSARY_MEDIA_ROOT'), 'browser-media')) {
    throw new RuntimeException('Set up the isolated browser test database and media directory first.');
}

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$disk = Storage::disk('anniversary');
function fixtureWav(float $frequency, int $seconds): string
{
    $sampleRate = 8000;
    $samples = '';
    for ($i = 0; $i < $sampleRate * $seconds; $i++) {
        $sample = sin(2 * M_PI * $frequency * $i / $sampleRate);
        $samples .= chr((int) (128 + 8 * $sample));
    }

    return 'RIFF'.pack('V', 36 + strlen($samples)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, $sampleRate, $sampleRate, 1, 8)
        .'data'.pack('V', strlen($samples)).$samples;
}

$disk->put('songs/browser.wav', fixtureWav(330, 20));
$disk->put('songs/second.wav', fixtureWav(220, 20));
$disk->put('voice-messages/browser.wav', fixtureWav(440, 3));
$disk->put('memories/browser.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN2kAAAAASUVORK5CYII='));

WebsiteSetting::first()->update([
    'is_published' => true, 'relationship_start_date' => '2020-02-29',
    'feature_settings' => ['autoplay' => false, 'resume' => true],
]);
Cache::forget('anniversary-settings');
Song::firstOrCreate(['title' => 'Browser fixture song'], ['artist' => 'Test fixture', 'audio_path' => 'songs/browser.wav', 'is_published' => true]);
Song::firstOrCreate(['title' => 'Second fixture song'], ['artist' => 'Test fixture', 'audio_path' => 'songs/second.wav', 'is_published' => true, 'display_order' => 1]);
VoiceMessage::firstOrCreate(['title' => 'Browser fixture recording'], [
    'audio_path' => 'voice-messages/browser.wav', 'message_after_playback' => 'End of fixture', 'is_published' => true,
]);
$locked = VoiceMessage::firstOrCreate(['title' => 'Locked fixture recording'], [
    'audio_path' => 'voice-messages/browser.wav', 'unlock_condition' => 'gift', 'is_published' => true,
]);
FinalSurprise::first()->update(['voice_message_id' => $locked->id]);
LoveLetter::firstOrCreate(['title' => 'Browser fixture letter'], ['content' => 'A typed love letter.', 'typewriter_enabled' => true, 'is_published' => true]);
LoveReason::firstOrCreate(['message' => 'A reason to remember.'], ['is_published' => true]);
Memory::firstOrCreate(['title' => 'Browser fixture memory'], [
    'media_path' => 'memories/browser.png', 'media_type' => 'image', 'is_published' => true,
]);
User::firstOrCreate(['email' => 'browser-test@example.test'], ['name' => 'Browser fixture', 'password' => 'fixture-only-password']);
