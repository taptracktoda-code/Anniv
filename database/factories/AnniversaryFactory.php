<?php

namespace Database\Factories;

use App\Models\Bouquet;
use App\Models\FinalSurprise;
use App\Models\Invitation;
use App\Models\InvitationAcceptance;
use App\Models\LinerNote;
use App\Models\LoveLetter;
use App\Models\LoveReason;
use App\Models\Memory;
use App\Models\Song;
use App\Models\Video;
use App\Models\VoiceMessage;
use App\Models\WebsiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AnniversaryFactory extends Factory
{
    public static function forRecord(string $model): self
    {
        $factory = new self;
        $factory->model = $model;

        return $factory;
    }

    protected function newInstance(array $arguments = [])
    {
        $factory = parent::newInstance($arguments);
        $factory->model = $this->model;

        return $factory;
    }

    public function definition(): array
    {
        $title = $this->faker->sentence(4);
        $message = $this->faker->paragraph();

        return match ($this->model) {
            WebsiteSetting::class => ['website_title' => $title, 'timezone' => 'Asia/Manila'],
            Invitation::class => [
                'title' => $title, 'message' => $message, 'opening_text' => 'Tap to Open',
                'accept_button_text' => 'Accept Invitation', 'transition_duration' => 8,
            ],
            Song::class => ['title' => $title, 'artist' => $this->faker->name(), 'dedication' => $message],
            VoiceMessage::class => ['title' => $title, 'description' => $message, 'unlock_condition' => 'always'],
            LoveLetter::class => ['title' => $title, 'content' => $message, 'typewriter_enabled' => true],
            Memory::class => ['title' => $title, 'caption' => $message, 'media_type' => 'image'],
            LoveReason::class => ['message' => $message],
            Bouquet::class => ['title' => $title, 'flower_type' => 'Roses', 'flower_quantity' => 7, 'greeting_message' => $message],
            Video::class => ['title' => $title, 'description' => $message],
            FinalSurprise::class, LinerNote::class => ['title' => $title, 'message' => $message],
            InvitationAcceptance::class => [
                'invitation_id' => Invitation::factory(),
                'acceptance_identifier' => hash('sha256', Str::random(48)),
                'accepted_at' => now(),
            ],
        };
    }
}
