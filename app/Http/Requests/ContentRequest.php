<?php

namespace App\Http\Requests;

use App\Services\MediaStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $module = $this->route('module');
        $fields = config('anniversary.modules.'.$module.'.fields') ?? abort(404);
        $rules = [];

        foreach ($fields as $field => $type) {
            if ($field === 'media_type') {
                continue;
            }

            $required = in_array($field, ['title', 'website_title', 'timezone', 'content'])
                || ($field === 'message' && $module !== 'settings')
                || (in_array($field, ['audio_path', 'media_path', 'video_path']) && ! $this->route('id'));

            $rule = match ($type) {
                'text' => 'string|max:30000',
                'number' => 'integer|min:0|max:1000000',
                'seconds' => 'integer|min:2|max:15',
                'flowers' => 'integer|min:1|max:15',
                'bool' => 'boolean',
                'date' => 'date_format:Y-m-d',
                'datetime' => 'date_format:Y-m-d\TH:i',
                'timezone' => 'timezone',
                'color' => 'regex:/^#[0-9a-fA-F]{6}$/',
                'url' => 'url:http,https|max:2000',
                'email' => 'email|max:254',
                'voice' => 'integer|exists:voice_messages,id',
                'linkedVideo' => 'integer|exists:videos,id',
                'secret' => 'string|min:8|max:72',
                'json' => 'json|max:5000',
                default => MediaStorage::TYPES[$type] ?? 'string|max:255',
            };

            $rules[$field] = array_merge(
                [$required ? 'required' : 'nullable'],
                str_starts_with($type, 'choice:') ? [Rule::in(explode(',', substr($type, 7)))] : explode('|', $rule)
            );
        }

        $rules['expires_at'][] = 'after:available_at';
        if (! $this->filled('available_at')) {
            unset($rules['expires_at'][array_key_last($rules['expires_at'])]);
        }
        if ($module !== 'invitations') {
            unset($rules['expires_at']);
        }

        if ($module === 'memories') {
            $imageLimit = static function ($attribute, $file, $fail): void {
                if ($file instanceof \Illuminate\Http\UploadedFile &&
                    str_starts_with((string) $file->getMimeType(), 'image/') && $file->getSize() > 10 * 1024 * 1024) {
                    $fail('Each photograph must be no larger than 10 MB.');
                }
            };
            $rules['media_path'][] = $imageLimit;
            if (! $this->route('id')) {
                $rules['additional_media'] = 'nullable|array|max:8';
                $rules['additional_media.*'] = [...explode('|', MediaStorage::TYPES['memory']), $imageLimit];
            }
        }

        return $rules;
    }
}
