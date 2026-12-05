<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\WebsiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class WebsiteContent
{
    public function invalidate(): void
    {
        Cache::forget('anniversary-settings');
        Cache::forever('anniversary-revision', (string) \Illuminate\Support\Str::uuid());
    }

    public function revision(): string
    {
        return Cache::get('anniversary-revision', '0');
    }

    public function settings(): WebsiteSetting
    {
        return Cache::remember('anniversary-settings', 300, fn () => WebsiteSetting::first() ?? new WebsiteSetting);
    }

    public function enabled(WebsiteSetting $settings, string $feature): bool
    {
        return $settings->feature_settings[$feature] ?? $feature !== 'notify';
    }

    public function accessible(Request $request, WebsiteSetting $settings): bool
    {
        return ! $settings->access_protection_enabled ||
            ($settings->access_password_hash && hash_equals(
                hash('sha256', $settings->access_password_hash),
                (string) $request->session()->get('anniversary.access')
            ));
    }

    public function invitation(bool $preview = false): ?Invitation
    {
        $query = Invitation::latest('id');

        if (! $preview) {
            $query->where('is_published', true)
                ->where(fn ($q) => $q->whereNull('available_at')->orWhere('available_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        }

        return $query->first();
    }

    public function records(WebsiteSetting $settings, bool $preview): array
    {
        $data = [];
        foreach (config('anniversary.modules') as $key => $module) {
            if (in_array($key, ['settings', 'invitations'])) {
                continue;
            }

            $query = $module['model']::query();
            if (isset($module['fields']['display_order'])) {
                $query->orderBy('display_order');
            }

            $data[$key] = $preview || $this->enabled($settings, $key)
                ? $query->when(! $preview, fn ($q) => $q->where('is_published', true))->orderBy('id')->get()
                : collect();
        }

        return $data;
    }
}
