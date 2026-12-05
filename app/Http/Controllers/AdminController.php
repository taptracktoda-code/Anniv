<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContentRequest;
use App\Models\InvitationAcceptance;
use App\Models\Video;
use App\Models\VoiceMessage;
use App\Models\WebsiteSetting;
use App\Services\MediaStorage;
use App\Services\WebsiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function loginForm()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string|max:72']);
        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Those credentials did not match.'])->withInput($request->only('email'));
        }
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function dashboard(WebsiteContent $content)
    {
        $counts = [];
        foreach (['songs', 'voice-messages', 'memories', 'love-letters', 'love-reasons'] as $key) {
            $counts[$key] = $this->module($key)['model']::count();
        }

        return view('admin.dashboard', [
            'settings' => $content->settings(), 'counts' => $counts,
            'latest' => InvitationAcceptance::latest('accepted_at')->first(),
        ]);
    }

    public function preview(Request $request, AnniversaryController $anniversary)
    {
        return $request->boolean('mobile') ? view('admin.mobile') : $anniversary->show($request, true);
    }

    public function saveDateInvitation(Request $request, WebsiteContent $content)
    {
        $copy = $request->validate([
            'title' => 'present|nullable|string|max:80',
            'question' => 'present|nullable|string|max:300',
            'yes_label' => 'present|nullable|string|max:24',
            'no_label' => 'present|nullable|string|max:24',
            'confirmation' => 'present|nullable|string|max:300',
        ]);

        $settings = WebsiteSetting::first() ?? new WebsiteSetting;
        $settings->date_invitation = array_filter($copy, fn ($value) => $value !== null);
        $settings->save();
        $content->invalidate();

        return redirect(route('admin.dashboard').'#date-invitation')->with('status', 'Date invitation saved.');
    }

    public function index(string $module)
    {
        $definition = $this->module($module);
        if ($module === 'settings') {
            return $this->edit($module, WebsiteSetting::value('id'));
        }
        $query = $definition['model']::query();
        if (isset($definition['fields']['display_order'])) {
            $query->orderBy('display_order');
        }

        return view('admin.index', ['module' => $module, 'records' => $query->orderBy('id')->paginate(30)]);
    }

    public function edit(string $module, ?int $id = null)
    {
        $definition = $this->module($module);
        $model = $definition['model'];
        $record = $id ? $model::findOrFail($id) : new $model;

        return view('admin.edit', [
            'module' => $module, 'record' => $record, 'fields' => $definition['fields'],
            'voices' => in_array('voice', $definition['fields']) ? VoiceMessage::orderBy('title')->pluck('title', 'id') : [],
            'videos' => in_array('linkedVideo', $definition['fields']) ? Video::orderBy('title')->pluck('title', 'id') : [],
        ]);
    }

    public function save(ContentRequest $request, string $module, ?int $id = null)
    {
        $definition = $this->module($module);
        $model = $definition['model'];
        $record = $id ? $model::findOrFail($id) : new $model;
        $values = $request->validated();

        if ($module === 'settings') {
            abort_if(! $id && WebsiteSetting::exists(), 409);
            if (! empty($values['access_password_hash'])) {
                $values['access_password_hash'] = Hash::make($values['access_password_hash']);
            } else {
                unset($values['access_password_hash']);
            }
            if (! empty($values['access_protection_enabled']) && ! ($values['access_password_hash'] ?? $record->access_password_hash)) {
                throw ValidationException::withMessages(['access_password_hash' => 'Set an access password before enabling protection.']);
            }
        }

        foreach ($definition['fields'] as $field => $type) {
            if ($type === 'json' && isset($values[$field])) {
                $values[$field] = json_decode($values[$field], true, flags: JSON_THROW_ON_ERROR);
            }
            if (isset(MediaStorage::TYPES[$type]) && empty($values[$field])) {
                unset($values[$field]);
            }
            if (isset($values[$field]) && $type === 'datetime') {
                $values[$field] = \Illuminate\Support\Carbon::parse(
                    $values[$field], WebsiteSetting::value('timezone') ?? 'Asia/Manila'
                )->utc()->format('Y-m-d H:i:s');
            }
            if ($field === 'display_order' && array_key_exists($field, $values) && $values[$field] === null) {
                $values[$field] = 0;
            }
        }

        $additional = $values['additional_media'] ?? [];
        unset($values['additional_media']);
        $storage = app(MediaStorage::class);
        if ($additional) {
            $storage->createMemories($values, $additional, $definition['fields']);
        } else {
            $storage->replace($values, $definition['fields'], $record, $module);
        }
        app(WebsiteContent::class)->invalidate();

        $request->session()->flash('status', 'Changes saved.');
        $url = route('admin.index', $module);

        return $request->expectsJson()
            ? response()->json(['redirect' => $url])->header('X-Upload-Redirect', $url)
            : redirect($url);
    }

    public function reorder(Request $request, string $module)
    {
        $definition = $this->module($module);
        abort_unless(isset($definition['fields']['display_order']), 404);
        $model = $definition['model'];
        $data = $request->validate(['order' => 'required|array|max:30', 'order.*' => 'required|integer|distinct']);

        DB::transaction(function () use ($model, $data) {
            $items = $model::orderBy('display_order')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $selected = collect($data['order'])->map(fn ($id) => $items->get($id));
            abort_if($selected->contains(null), 422);

            foreach ($items->values() as $rank => $item) {
                $result = in_array($item->id, $data['order']) ? $selected->shift() : $item;
                if ($result->display_order !== $rank) {
                    $result->update(['display_order' => $rank]);
                }
            }
        });

        app(WebsiteContent::class)->invalidate();

        return back()->with('status', 'Order saved.');
    }

    public function delete(string $module, int $id)
    {
        abort_if($module === 'settings', 405);
        $definition = $this->module($module);
        $record = $definition['model']::findOrFail($id);
        $paths = [];
        foreach ($definition['fields'] as $field => $type) {
            if (isset(MediaStorage::TYPES[$type]) && $record->{$field}) {
                $paths[] = $record->{$field};
            }
        }
        $record->deleteOrFail();
        foreach ($paths as $path) {
            app(MediaStorage::class)->removeUnused($path);
        }

        app(WebsiteContent::class)->invalidate();

        return back()->with('status', 'Item deleted.');
    }

    public function features(WebsiteContent $content)
    {
        return view('admin.features', ['settings' => $content->settings(), 'content' => $content]);
    }

    public function saveFeatures(Request $request)
    {
        $features = collect(config('anniversary.features'))->map(fn ($label, $key) => $request->boolean($key))->all();
        $settings = WebsiteSetting::first() ?? new WebsiteSetting(['website_title' => 'A Mixtape for You', 'timezone' => 'Asia/Manila']);
        $settings->fill(['feature_settings' => $features])->save();
        app(WebsiteContent::class)->invalidate();

        return back()->with('status', 'Features updated.');
    }

    public function profile()
    {
        return view('admin.profile');
    }

    public function saveProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'current_password' => 'required|current_password',
            'password' => 'nullable|string|min:12|max:72|confirmed',
        ]);
        $user->email = strtolower($data['email']);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();
        $request->session()->regenerate();

        return back()->with('status', 'Credentials updated.');
    }

    public function acceptances()
    {
        return view('admin.acceptances', ['records' => InvitationAcceptance::with('invitation')->latest('accepted_at')->paginate(30)]);
    }

    public function resetAcceptances()
    {
        InvitationAcceptance::query()->delete();

        return back()->with('status', 'Acceptance records reset.');
    }

    private function module(string $module): array
    {
        return config('anniversary.modules')[$module] ?? abort(404);
    }
}
