<?php

namespace Database\Seeders;

use App\Models\Bouquet;
use App\Models\FinalSurprise;
use App\Models\Invitation;
use App\Models\LinerNote;
use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        WebsiteSetting::firstOrCreate([], [
            'website_title' => 'A Mixtape for You', 'website_subtitle' => 'An Invitation to Forever',
            'recipient_name' => 'My Favorite Person', 'timezone' => 'Asia/Manila',
            'counter_heading' => 'Every second with you is worth remembering.',
            'is_published' => app()->environment('local'),
        ]);
        Invitation::firstOrCreate([], [
            'title' => 'To My Favorite Person,',
            'message' => "I prepared something special for you. A little surprise filled with music, flowers, memories, and all the things that remind me of you.\n\nWill you accept my invitation?",
            'opening_text' => 'Tap to Open', 'accept_button_text' => 'Accept Invitation ♡',
            'transition_duration' => 8, 'is_published' => true,
        ]);
        LinerNote::firstOrCreate([], [
            'title' => 'Hey, my love!',
            'message' => "I made this little mixtape for you because sometimes music expresses the things I cannot put into words. Every song here reminds me of you and the memories we've made together.\n\nWhenever you miss me, you can always come back here and listen.",
            'signature' => 'Forever yours.', 'is_published' => true,
        ]);
        Bouquet::firstOrCreate([], [
            'title' => 'Flowers for you', 'flower_type' => 'Mixed bouquet', 'flower_quantity' => 7,
            'ribbon_color' => '#E9B1B7', 'greeting_message' => 'Flowers for my favorite girl, because you deserve beautiful things every day.',
            'is_animated' => true, 'is_published' => true,
        ]);
        FinalSurprise::firstOrCreate([], [
            'title' => 'One Last Surprise...',
            'message' => "Happy Anniversary, My Love!\n\nIf I could choose again, in every lifetime, I would still choose you.",
            'final_promise' => 'Today, Tomorrow, Always.', 'replay_enabled' => true, 'is_animated' => true,
            'is_published' => true,
        ]);

        Cache::forget('anniversary-settings');
    }
}
