<?php

namespace App\Services;

use App\Models\AnniversaryRecord;
use App\Models\Memory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorage
{
    public const TYPES = [
        'song' => 'mimes:mp3,m4a,wav,mp4|max:20480',
        'audio' => 'mimes:mp3,m4a,wav,mp4,webm,weba,ogg|max:25600',
        'image' => 'mimes:jpg,jpeg,png,webp|max:10240',
        'video' => 'mimes:mp4,webm|max:102400',
        'memory' => 'mimes:jpg,jpeg,png,webp,mp4,webm|max:102400',
    ];

    public static function disk()
    {
        return Storage::disk('anniversary');
    }

    public function replace(array $values, array $fields, AnniversaryRecord $record, string $module): void
    {
        $new = [];
        $old = [];

        try {
            foreach ($fields as $field => $type) {
                if (! isset(self::TYPES[$type], $values[$field])) {
                    continue;
                }

                $file = $values[$field];
                $new[] = $path = $file->store($module, 'anniversary');
                $values[$field] = $path;

                if ($field === 'media_path') {
                    $values['media_type'] = str_starts_with($file->getMimeType(), 'image/') ? 'image' : 'video';
                }
            }

            DB::transaction(function () use ($record, $values, $fields, &$old) {
                if ($record->exists) {
                    $locked = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
                    $old = [];
                    foreach ($fields as $field => $type) {
                        if (isset(self::TYPES[$type], $values[$field])) {
                            $old[] = $locked->{$field};
                        }
                    }
                    $record = $locked;
                }
                $record->fill($values)->saveOrFail();
            });
        } catch (\Throwable $e) {
            self::disk()->delete($new);
            throw $e;
        }

        foreach (array_filter($old) as $path) {
            $this->removeUnused($path);
        }
    }

    public function createMemories(array $values, array $additional, array $fields): void
    {
        $uploads = [];
        try {
            DB::transaction(function () use ($values, $additional, $fields, &$uploads) {
                $primary = new Memory;
                $this->replace($values, $fields, $primary, 'memories');
                $uploads = array_values(array_filter([$primary->media_path, $primary->thumbnail_path]));

                foreach ($additional as $index => $file) {
                    $memory = new Memory;
                    $copy = $values;
                    unset($copy['thumbnail_path']);
                    $copy['media_path'] = $file;
                    $copy['title'] = Str::limit($values['title'], 235).' ('.($index + 2).')';
                    $copy['display_order'] = ($values['display_order'] ?? 0) + $index + 1;
                    $this->replace($copy, $fields, $memory, 'memories');
                    $uploads[] = $memory->media_path;
                }
            });
        } catch (\Throwable $error) {
            self::disk()->delete($uploads);
            throw $error;
        }
    }

    public function removeUnused(string $path): void
    {
        foreach (config('anniversary.modules') as $module) {
            foreach ($module['fields'] as $field => $type) {
                if (isset(self::TYPES[$type]) && $module['model']::where($field, $path)->exists()) {
                    return;
                }
            }
        }

        self::disk()->delete($path);
    }
}
