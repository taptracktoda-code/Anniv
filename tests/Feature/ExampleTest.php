<?php

namespace Tests\Feature;

use App\Jobs\SendAcceptance;
use App\Models\Invitation;
use App\Models\InvitationAcceptance;
use App\Models\Song;
use App\Models\User;
use App\Models\VoiceMessage;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    private function publish(): Invitation
    {
        $this->seed();
        WebsiteSetting::first()->update(['is_published' => true]);
        Cache::forget('anniversary-settings');

        return Invitation::first();
    }

    private function wav(string $name = 'recording.wav'): UploadedFile
    {
        $silence = str_repeat("\0", 800);
        $wav = 'RIFF'.pack('V', 36 + strlen($silence)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8)
            .'data'.pack('V', strlen($silence)).$silence;

        return UploadedFile::fake()->createWithContent($name, $wav);
    }

    public function test_visitor_cannot_manage_content_and_registration_is_disabled(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/voice-messages/create')->assertRedirect('/admin/login');
        $this->get('/admin/preview')->assertRedirect('/admin/login');
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_date_rsvp_is_saved_once_and_visible_to_the_visitor_and_admin(): void
    {
        $invitation = $this->publish();
        $payload = ['invitation' => $invitation->id];

        $this->get('/')->assertOk()->assertViewHas('dateAccepted', false);
        $this->postJson('/invitation/date-rsvp', $payload)->assertForbidden();
        $this->postJson('/invitation/accept', $payload)->assertOk();
        $this->postJson('/invitation/date-rsvp', ['invitation' => $invitation->id + 1])->assertConflict();
        $this->postJson('/invitation/date-rsvp', $payload)->assertNoContent();
        $acceptedAt = InvitationAcceptance::firstOrFail()->date_accepted_at;
        $this->assertNotNull($acceptedAt);

        $this->travel(1)->minute();
        $this->postJson('/invitation/date-rsvp', $payload)->assertNoContent();
        $this->assertDatabaseCount('invitation_acceptances', 1);
        $this->assertEquals($acceptedAt, InvitationAcceptance::firstOrFail()->date_accepted_at);
        $this->get('/')->assertOk()->assertViewHas('dateAccepted', true);

        $this->actingAs(User::factory()->create());
        $this->get('/admin/acceptances')->assertOk()->assertSee('Date RSVP: Yes');
        $this->get('/admin/preview')->assertOk()->assertViewHas('dateAccepted', false);

        WebsiteSetting::first()->update(['feature_settings' => ['date-invitation' => false]]);
        Cache::forget('anniversary-settings');
        $this->get('/')->assertOk()->assertDontSee('A Date Invitation');
        $this->postJson('/invitation/date-rsvp', $payload)->assertForbidden();
    }

    public function test_admin_can_edit_and_restore_the_date_invitation_text(): void
    {
        $this->publish();
        $copy = [
            'title' => 'An evening together',
            'question' => 'Want to get dinner with me?',
            'yes_label' => 'I would love to',
            'no_label' => 'Maybe later',
            'confirmation' => 'See you at dinner!',
        ];

        $this->get('/')->assertOk()->assertSee('will you go on lablab with me?');
        $this->put('/admin/date-invitation', $copy)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create());
        $this->get('/admin/dashboard')->assertOk()->assertSee('Edit date invitation');
        $this->put('/admin/date-invitation', $copy)->assertRedirect(route('admin.dashboard').'#date-invitation');
        $this->get('/admin/dashboard')->assertOk()->assertSee($copy['question']);
        $this->get('/')->assertOk()->assertSeeTextInOrder(array_values($copy));
        $this->get('/admin/preview')->assertOk()->assertSee($copy['confirmation']);

        $this->put('/admin/date-invitation', array_fill_keys(array_keys($copy), ''))
            ->assertRedirect(route('admin.dashboard').'#date-invitation');
        $this->get('/')->assertOk()->assertSee('will you go on lablab with me?')->assertDontSee($copy['question']);
    }

    public function test_acceptance_shows_the_first_device_and_keeps_older_records_readable(): void
    {
        $invitation = $this->publish();
        $payload = ['invitation' => $invitation->id];
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.0 Mobile/15E148 Safari/604.1';
        $windows = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0';

        $this->get('/', ['User-Agent' => $iphone])->assertOk();
        $this->assertDatabaseEmpty('invitation_acceptances');
        $this->postJson('/invitation/accept', $payload, ['User-Agent' => $iphone])->assertOk();
        $this->postJson('/invitation/accept', $payload, ['User-Agent' => $windows])->assertOk();
        $this->assertDatabaseCount('invitation_acceptances', 1);
        $this->assertSame('iPhone · Safari', InvitationAcceptance::firstOrFail()->device);

        $this->withSession(['anniversary.visitor' => 'another-visitor'])
            ->postJson('/invitation/accept', $payload, ['User-Agent' => $windows])->assertOk();
        InvitationAcceptance::factory()->create(['invitation_id' => $invitation->id]);
        $this->actingAs(User::factory()->create())->get('/admin/acceptances')->assertOk()
            ->assertSee('Device: iPhone · Safari')->assertSee('Device: Windows · Edge')->assertSee('Device: Unavailable');
    }

    public function test_admin_can_log_in_edit_credentials_and_log_out(): void
    {
        User::factory()->create(['email' => 'owner@example.test', 'password' => 'first-password']);
        $this->get('/admin/login')->assertOk();
        $this->post('/admin/login', ['email' => 'owner@example.test', 'password' => 'first-password'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
        $this->get('/admin/dashboard')->assertOk()->assertSee('Overview');
        $this->put('/admin/profile', [
            'email' => 'updated@example.test', 'current_password' => 'first-password',
            'password' => 'second-password', 'password_confirmation' => 'second-password',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('second-password', User::first()->password));
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_settings_and_feature_flags_control_visibility_and_preview(): void
    {
        $this->publish();
        $id = WebsiteSetting::value('id');
        $this->get('/')->assertOk()->assertSee('Flowers for You');
        $this->actingAs(User::factory()->create());
        foreach (['/admin/settings', '/admin/features', '/admin/profile', '/admin/acceptances', '/admin/preview?mobile=1'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->put('/admin/settings/'.$id, [
            'website_title' => 'For Us', 'timezone' => 'Asia/Manila', 'is_published' => true,
        ])->assertRedirect('/admin/settings');
        $this->put('/admin/features', ['bloom' => '1'])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('For Us')->assertDontSee('Flowers for You');
        $this->put('/admin/settings/'.$id, [
            'website_title' => 'For Us', 'timezone' => 'Asia/Manila', 'is_published' => false,
        ])->assertRedirect();
        $this->get('/')->assertStatus(503);
        $this->get('/admin/preview')->assertOk()->assertSee('For Us');
    }

    public function test_song_and_voice_upload_edit_replacement_and_deletion(): void
    {
        Storage::fake('anniversary');
        $this->actingAs(User::factory()->create());
        foreach (['songs' => Song::class, 'voice-messages' => VoiceMessage::class] as $key => $model) {
            $this->get('/admin/'.$key.'/create')->assertOk();
            $this->post('/admin/'.$key, [
                'title' => 'For my love', 'audio_path' => $this->wav(), 'is_published' => true,
            ])->assertRedirect('/admin/'.$key);
            $record = $model::firstOrFail();
            $previous = $record->audio_path;
            Storage::disk('anniversary')->assertExists($previous);
            $this->get('/admin/'.$key.'/'.$record->id.'/edit')->assertOk();
            $this->get('/media/'.$key.'/'.$record->id.'/audio_path?preview=1')->assertOk();
            $this->put('/admin/'.$key.'/'.$record->id, [
                'title' => 'New title', 'audio_path' => $this->wav('new.wav'),
            ])->assertRedirect('/admin/'.$key);
            $record->refresh();
            $this->assertSame('New title', $record->title);
            Storage::disk('anniversary')->assertMissing($previous);
            Storage::disk('anniversary')->assertExists($record->audio_path);
            $this->delete('/admin/'.$key.'/'.$record->id)->assertRedirect();
            Storage::disk('anniversary')->assertMissing($record->audio_path);
            $this->assertDatabaseMissing($record->getTable(), ['id' => $record->id]);
        }
        $fake = UploadedFile::fake()->createWithContent('bad.wav', '<script>test</script>');
        $upload = new UploadedFile($fake->getPathname(), 'bad.wav', 'audio/wav', UPLOAD_ERR_OK, true);
        $this->postJson('/admin/songs', ['title' => 'Invalid', 'audio_path' => $upload])
            ->assertUnprocessable()->assertJsonValidationErrors('audio_path');
    }

    public function test_love_letters_and_memories_can_be_created_edited_and_deleted(): void
    {
        Storage::fake('anniversary');
        $this->actingAs(User::factory()->create());
        $this->post('/admin/love-letters', ['title' => 'A letter', 'content' => '<script>alert(1)</script>', 'is_published' => true])
            ->assertRedirect('/admin/love-letters');
        $letter = \App\Models\LoveLetter::firstOrFail();
        $this->get('/admin/love-letters/'.$letter->id.'/edit')->assertOk();
        $this->put('/admin/love-letters/'.$letter->id, ['title' => 'A second draft', 'content' => 'Content'])->assertRedirect();
        $this->delete('/admin/love-letters/'.$letter->id)->assertRedirect();
        $this->post('/admin/memories', [
            'title' => 'Our moment', 'media_path' => UploadedFile::fake()->image('memory.jpg'), 'is_published' => true,
        ])->assertRedirect('/admin/memories');
        $memory = \App\Models\Memory::firstOrFail();
        $this->assertSame('image', $memory->media_type);
        $this->get('/admin/memories/'.$memory->id.'/edit')->assertOk();
        $this->put('/admin/memories/'.$memory->id, ['title' => 'Our other moment'])->assertRedirect();
        $this->delete('/admin/memories/'.$memory->id)->assertRedirect();
        Storage::disk('anniversary')->assertMissing($memory->media_path);
    }

    public function test_batched_memories_and_reordering_return_to_the_admin_list(): void
    {
        Storage::fake('anniversary');
        $this->actingAs(User::factory()->create());

        $this->post('/admin/memories', [
            'title' => 'Our afternoon', 'media_path' => UploadedFile::fake()->image('first.jpg'),
            'additional_media' => [UploadedFile::fake()->image('second.jpg')], 'is_published' => true,
        ], ['Accept' => 'application/json'])->assertOk()
            ->assertHeader('X-Upload-Redirect', route('admin.index', 'memories'))
            ->assertJsonPath('redirect', route('admin.index', 'memories'));

        [$first, $second] = \App\Models\Memory::orderBy('id')->get();
        $this->assertSame('Our afternoon (2)', $second->title);
        Storage::disk('anniversary')->assertExists([$first->media_path, $second->media_path]);

        $this->get('/admin/memories')->assertOk()->assertSee('Save display order');
        $this->post('/admin/memories/reorder', ['order' => [$second->id, $first->id]])->assertRedirect();
        $this->assertSame([$second->id, $first->id], \App\Models\Memory::orderBy('display_order')->pluck('id')->all());
    }

    public function test_published_media_upload_changes_the_live_revision_and_can_be_streamed(): void
    {
        $invitation = $this->publish();
        Storage::fake('anniversary');
        $initial = $this->getJson('/invitation/revision')->assertOk()->json('revision');
        $this->actingAs(User::factory()->create());
        $this->post('/admin/videos', [
            'title' => 'Video upload',
            'video_path' => UploadedFile::fake()->create('video.mp4', 3000, 'video/mp4'),
            'poster_path' => UploadedFile::fake()->image('poster.png'),
            'is_published' => true,
        ], ['Accept' => 'application/json'])->assertOk()->assertHeader('X-Upload-Redirect', route('admin.index', 'videos'));
        $video = \App\Models\Video::firstOrFail();
        Storage::disk('anniversary')->assertExists([$video->video_path, $video->poster_path]);
        $this->assertNotSame($initial, $this->getJson('/invitation/revision')->assertOk()->json('revision'));
        $this->postJson('/invitation/accept', ['invitation' => $invitation->id])->assertOk();
        $this->get('/media/videos/'.$video->id.'/video_path')->assertOk();
        $this->get('/media/videos/'.$video->id.'/poster_path')->assertOk();
    }

    public function test_factories_can_make_records_and_link_acceptances(): void
    {
        Song::factory()->count(2)->create(['is_published' => true]);
        $acceptance = \App\Models\InvitationAcceptance::factory()->create();
        $this->assertDatabaseCount('songs', 2);
        $this->assertInstanceOf(Invitation::class, $acceptance->invitation);
    }

    public function test_password_publication_and_acceptance_protect_media_with_range_support(): void
    {
        $invitation = $this->publish();
        Storage::fake('anniversary');
        Storage::disk('anniversary')->put('songs/test.wav', '0123456789');
        $song = Song::create(['title' => 'Protected Song', 'audio_path' => 'songs/test.wav', 'is_published' => true]);
        $settings = WebsiteSetting::first();
        $settings->update(['access_protection_enabled' => true, 'access_password_hash' => Hash::make('open-sesame')]);
        Cache::forget('anniversary-settings');
        $url = '/media/songs/'.$song->id.'/audio_path';
        $this->get('/')->assertRedirect('/access');
        $this->get('/access')->assertOk();
        $this->get($url)->assertForbidden();
        $this->get($url.'?preview=1')->assertForbidden();
        $this->post('/access', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/access', ['password' => 'open-sesame'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Protected Song');
        $this->get($url)->assertForbidden();
        $this->postJson('/invitation/accept', ['invitation' => $invitation->id])->assertOk();
        $this->get($url)->assertOk();
        $this->get($url, ['Range' => 'bytes=2-5'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 2-5/10');
        $song->update(['is_published' => false]);
        $this->get($url)->assertNotFound();
        $this->get('/')->assertDontSee('Protected Song');
        $this->actingAs(User::factory()->create())->get($url.'?preview=1')->assertOk();
    }

    public function test_public_invitation_can_be_accepted_after_the_browser_session_expires(): void
    {
        $invitation = $this->publish();
        $response = $this->getJson('/invitation/session')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $response->assertJsonPath('token', session()->token());
        $response->assertSessionMissing('anniversary.visitor');

        $this->postJson('/invitation/accept', ['invitation' => $invitation->id])
            ->assertOk()->assertSessionHas('anniversary.accepted', $invitation->id);
        $this->assertDatabaseCount('invitation_acceptances', 1);
    }

    public function test_acceptance_is_unique_and_queues_one_email(): void
    {
        $invitation = $this->publish();
        WebsiteSetting::first()->update(['notify_email' => 'owner@example.test', 'feature_settings' => ['notify' => true]]);
        Cache::forget('anniversary-settings');
        Queue::fake();
        $this->get('/')->assertOk();
        $this->postJson('/invitation/accept', ['invitation' => 999])->assertConflict();
        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/invitation/accept', ['invitation' => $invitation->id])->assertOk();
        }
        $this->assertDatabaseCount('invitation_acceptances', 1);
        Queue::assertPushed(SendAcceptance::class, 1);
        $job = Queue::pushed(SendAcceptance::class)->sole();
        $job->handle();
        $job->handle();
        $this->assertNotNull(\App\Models\InvitationAcceptance::first()->notification_sent_at);
        $this->assertCount(1, Mail::getSymfonyTransport()->messages());
        $this->actingAs(User::factory()->create())->get('/admin/acceptances')->assertOk()->assertSee('1 unique acceptances');
    }

    public function test_gift_unlocks_only_the_linked_voice_and_replay_revokes_access(): void
    {
        $invitation = $this->publish();
        Storage::fake('anniversary');
        Storage::disk('anniversary')->put('voice-messages/later.wav', 'protected recording');
        $voice = VoiceMessage::create([
            'title' => 'Private voice title', 'transcript' => 'Private transcript',
            'audio_path' => 'voice-messages/later.wav', 'unlock_condition' => 'gift', 'is_published' => true,
        ]);
        $gift = \App\Models\FinalSurprise::first();
        $gift->update(['voice_message_id' => $voice->id]);
        $url = '/media/voice-messages/'.$voice->id.'/audio_path';
        $this->get('/')->assertOk()->assertDontSee('Private transcript');
        $this->postJson('/invitation/gift/'.$gift->id)->assertForbidden();
        $this->postJson('/invitation/accept', ['invitation' => $invitation->id])->assertOk();
        $this->get($url)->assertForbidden();
        $this->postJson('/invitation/gift/'.$gift->id)->assertOk()->assertSee('Private transcript');
        $this->get($url)->assertOk();
        $this->postJson('/invitation/replay')->assertNoContent();
        $this->get($url)->assertForbidden();
        $this->postJson('/invitation/accept', ['invitation' => $invitation->id])->assertOk();
        $this->assertDatabaseCount('invitation_acceptances', 1);
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        $invitation = $this->publish();
        $this->get('/')->assertOk();
        $invitation->update(['expires_at' => now()->subSecond()]);
        $this->get('/')->assertNotFound();
        $this->postJson('/invitation/accept', ['invitation' => $invitation->id])->assertNotFound();
        $this->assertDatabaseCount('invitation_acceptances', 0);
    }
}
