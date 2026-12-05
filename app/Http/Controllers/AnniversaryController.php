<?php

namespace App\Http\Controllers;

use App\Jobs\SendAcceptance;
use App\Models\FinalSurprise;
use App\Models\InvitationAcceptance;
use App\Services\MediaStorage;
use App\Services\WebsiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AnniversaryController extends Controller
{
    public function __construct(private WebsiteContent $content) {}

    public function show(Request $request, bool $preview = false)
    {
        $revision = $this->content->revision();
        $settings = $this->content->settings();
        if (! $preview && (! $settings->is_published || $settings->is_maintenance)) {
            return response()->view('anniversary.notice', ['message' => 'Something lovely is coming soon.'], 503);
        }

        if (! $preview && ! $this->content->accessible($request, $settings)) {
            return redirect()->route('access');
        }

        $invitation = $this->content->invitation($preview);
        if (! $invitation) {
            return response()->view('anniversary.notice', ['message' => 'This invitation is currently unavailable.'], 404);
        }

        $visitor = $request->session()->get('anniversary.visitor') ?? Str::random(48);
        $request->session()->put('anniversary.visitor', $visitor);
        $accepted = $request->session()->get('anniversary.accepted') === $invitation->id;
        $records = $this->content->records($settings, $preview);
        $features = collect(config('anniversary.features'))->map(fn ($label, $key) => $this->content->enabled($settings, $key))->all();
        $dateAccepted = ! $preview && $features['date-invitation'] && InvitationAcceptance::query()
            ->where($this->acceptanceKey($invitation->id, $visitor))->whereNotNull('date_accepted_at')->exists();

        return response()->view('anniversary.index', compact('settings', 'invitation', 'preview', 'records', 'features', 'accepted', 'dateAccepted', 'revision'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function access(Request $request)
    {
        $settings = $this->content->settings();
        if (! $settings->is_published || $settings->is_maintenance || ! $settings->access_protection_enabled) {
            return redirect()->route('home');
        }

        return response()->view('anniversary.access', compact('settings'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function verify(Request $request)
    {
        $settings = $this->content->settings();
        if (! $settings->is_published || $settings->is_maintenance || ! $settings->access_protection_enabled) {
            return redirect()->route('home');
        }
        $data = $request->validate(['password' => 'required|string|max:72']);
        if (! $settings->access_password_hash || ! Hash::check($data['password'], $settings->access_password_hash)) {
            return back()->withErrors(['password' => 'That password did not open the invitation.']);
        }

        $request->session()->regenerate();
        $request->session()->put('anniversary.access', hash('sha256', $settings->access_password_hash));

        return redirect()->route('home');
    }

    public function revision(Request $request)
    {
        $settings = $this->content->settings();
        abort_unless($settings->is_published && ! $settings->is_maintenance && $this->content->accessible($request, $settings), 403);
        $invitation = $this->content->invitation() ?? abort(404);

        return response()->json(['revision' => $this->content->revision(), 'invitation' => $invitation->id]);
    }

    public function sessionToken(Request $request)
    {
        return response()->json(['token' => $request->session()->token()]);
    }

    public function accept(Request $request)
    {
        $settings = $this->content->settings();
        abort_unless($settings->is_published && ! $settings->is_maintenance && $this->content->accessible($request, $settings), 403);
        $invitation = $this->content->invitation() ?? abort(404);
        abort_unless((string) $request->input('invitation') === (string) $invitation->id, 409);
        $visitor = $request->session()->get('anniversary.visitor') ?? Str::random(48);
        $request->session()->put('anniversary.visitor', $visitor);

        $record = InvitationAcceptance::firstOrCreate($this->acceptanceKey($invitation->id, $visitor), [
            'accepted_at' => now(),
            'device' => $this->acceptanceDevice($request),
        ]);
        $request->session()->put('anniversary.accepted', $invitation->id);

        if ($record->wasRecentlyCreated && $this->content->enabled($settings, 'notify') && $settings->notify_email) {
            try {
                SendAcceptance::dispatch($record->id, $settings->notify_email);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json(['accepted' => true]);
    }

    public function acceptDate(Request $request)
    {
        $settings = $this->content->settings();
        abort_unless($settings->is_published && ! $settings->is_maintenance && $this->content->accessible($request, $settings)
            && $this->content->enabled($settings, 'date-invitation'), 403);
        $invitation = $this->content->invitation() ?? abort(404);
        abort_unless((string) $request->input('invitation') === (string) $invitation->id, 409);
        $visitor = $request->session()->get('anniversary.visitor');
        abort_unless($visitor && $request->session()->get('anniversary.accepted') === $invitation->id, 403);

        $record = InvitationAcceptance::where($this->acceptanceKey($invitation->id, $visitor))->first() ?? abort(409);
        InvitationAcceptance::whereKey($record->id)->whereNull('date_accepted_at')->update(['date_accepted_at' => now()]);

        return response()->noContent();
    }

    private function acceptanceKey(int $invitationId, string $visitor): array
    {
        return [
            'invitation_id' => $invitationId,
            'acceptance_identifier' => hash_hmac('sha256', $visitor, config('app.key')),
        ];
    }

    private function acceptanceDevice(Request $request): ?string
    {
        $agent = (string) $request->userAgent();
        $platform = trim((string) $request->header('Sec-CH-UA-Platform'), '"');
        $device = match (true) {
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPod') => 'iPod',
            $platform === 'Android' || str_contains($agent, 'Android') => 'Android',
            $platform === 'Windows' || str_contains($agent, 'Windows') => 'Windows',
            $platform === 'Chrome OS' || str_contains($agent, 'CrOS') => 'ChromeOS',
            $platform === 'macOS' => 'Mac',
            str_contains($agent, 'Macintosh') => 'Mac or iPad',
            $platform === 'iOS' => 'iPhone or iPad',
            $platform === 'Linux' || str_contains($agent, 'Linux') => 'Linux',
            $request->header('Sec-CH-UA-Mobile') === '?1' => 'Mobile device',
            default => null,
        };
        $browser = match (true) {
            Str::contains($agent, ['; wv)', 'FBAN/', 'FBAV/', 'Instagram ']) => 'In-app browser',
            Str::contains($agent, ['Edg/', 'EdgA/', 'EdgiOS/']) => 'Edge',
            Str::contains($agent, ['OPR/', 'OPiOS/']) => 'Opera',
            str_contains($agent, 'SamsungBrowser/') => 'Samsung Internet',
            Str::contains($agent, ['Firefox/', 'FxiOS/']) => 'Firefox',
            Str::contains($agent, ['Chrome/', 'CriOS/']) => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => null,
        };

        return $device && $browser ? $device.' · '.$browser : ($device ?? $browser);
    }

    public function gift(Request $request, int $id)
    {
        $settings = $this->content->settings();
        $invitation = $this->content->invitation();
        abort_unless($settings->is_published && ! $settings->is_maintenance && $this->content->accessible($request, $settings)
            && $invitation && $request->session()->get('anniversary.accepted') === $invitation->id
            && $this->content->enabled($settings, 'final-surprises'), 403);
        $gift = FinalSurprise::where('is_published', true)->findOrFail($id);
        $voice = $gift->voiceMessage;
        $fragment = '';
        if ($voice?->is_published && $voice->unlock_condition === 'gift' && $this->content->enabled($settings, 'voice-messages')) {
            $request->session()->put('anniversary.gift.'.$invitation->id.'.'.$voice->id, true);
            $media = fn ($type, $record, $field) => route('media', [$type, $record->id, $field]);
            $fragment = view('anniversary.voice', ['record' => $voice, 'media' => $media])->render();
        }

        return response()->json(['voice' => $fragment])->header('Cache-Control', 'private, no-store');
    }

    public function replay(Request $request)
    {
        $request->session()->forget(['anniversary.accepted', 'anniversary.gift']);

        return response()->noContent();
    }

    public function media(Request $request, string $type, int $id, string $field): BinaryFileResponse
    {
        $module = config('anniversary.modules.'.$type) ?? abort(404);
        abort_unless(isset(MediaStorage::TYPES[$module['fields'][$field] ?? '']), 404);
        $settings = $this->content->settings();
        $preview = $request->boolean('preview') && $request->user();

        if (! $preview) {
            abort_unless($settings->is_published && ! $settings->is_maintenance && $this->content->accessible($request, $settings), 403);
        }

        $record = $module['model']::findOrFail($id);
        if (! $preview) {
            abort_unless($record->is_published && $this->content->enabled($settings, $type), 404);
            $invitation = $this->content->invitation() ?? abort(404);
            if ($type === 'invitations') {
                abort_unless($record->id === $invitation->id, 404);
            } elseif ($type === 'settings') {
                abort_unless($record->id === $settings->id, 404);
            } else {
                abort_unless($request->session()->get('anniversary.accepted') === $invitation->id, 403);
                if ($type === 'voice-messages' && $record->unlock_condition === 'gift') {
                    abort_unless($request->session()->get('anniversary.gift.'.$invitation->id.'.'.$record->id) === true, 403);
                }
            }
        }

        $path = $record->{$field};
        abort_unless($path && MediaStorage::disk()->exists($path), 404);

        return response()->file(MediaStorage::disk()->path($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
