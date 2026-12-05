<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('envelope_image')->nullable();
            $table->string('envelope_design')->nullable();
            $table->string('opening_text')->nullable();
            $table->string('accept_button_text')->nullable();
            $table->unsignedTinyInteger('transition_duration')->nullable();
            $table->dateTime('available_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('songs', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('artist')->nullable();
            $table->string('audio_path')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->text('dedication')->nullable();
            $table->text('video_url')->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->index(['is_published', 'display_order']);
            $table->timestamps();
        });

        Schema::create('voice_messages', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('audio_path')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->string('category')->nullable();
            $table->text('transcript')->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->string('unlock_condition')->nullable();
            $table->text('message_after_playback')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->index(['is_published', 'display_order']);
            $table->timestamps();
        });

        Schema::create('love_letters', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('content')->nullable();
            $table->string('signature')->nullable();
            $table->date('letter_date')->nullable();
            $table->foreignId('voice_message_id')->nullable()->constrained('voice_messages')->nullOnDelete();
            $table->boolean('typewriter_enabled')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->index(['is_published', 'display_order']);
            $table->timestamps();
        });

        Schema::create('memories', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('caption')->nullable();
            $table->string('media_path')->nullable();
            $table->string('media_type')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->date('memory_date')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->index(['is_published', 'display_order']);
            $table->timestamps();
        });

        Schema::create('love_reasons', function (Blueprint $table) {
            $table->id();
            $table->text('message')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->index(['is_published', 'display_order']);
            $table->timestamps();
        });

        Schema::create('bouquets', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('flower_type')->nullable();
            $table->unsignedTinyInteger('flower_quantity')->nullable();
            $table->string('flower_color')->nullable();
            $table->string('ribbon_color')->nullable();
            $table->text('greeting_message')->nullable();
            $table->foreignId('voice_message_id')->nullable()->constrained('voice_messages')->nullOnDelete();
            $table->json('animation_settings')->nullable();
            $table->boolean('is_animated')->default(true);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('video_path')->nullable();
            $table->string('poster_path')->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->index(['is_published', 'display_order']);
            $table->timestamps();
        });

        Schema::create('final_surprises', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->string('gift_image_path')->nullable();
            $table->string('gift_design')->nullable();
            $table->foreignId('voice_message_id')->nullable()->constrained('voice_messages')->nullOnDelete();
            $table->foreignId('video_id')->nullable()->constrained('videos')->nullOnDelete();
            $table->string('date_location')->nullable();
            $table->dateTime('scheduled_date')->nullable();
            $table->string('dress_code')->nullable();
            $table->text('final_promise')->nullable();
            $table->boolean('replay_enabled')->default(true);
            $table->boolean('is_animated')->default(true);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('liner_notes', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->string('signature')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('website_settings', function (Blueprint $table) {
            $table->id();
            $table->string('website_title')->nullable();
            $table->string('website_subtitle')->nullable();
            $table->string('sender_name')->nullable();
            $table->string('recipient_name')->nullable();
            $table->date('relationship_start_date')->nullable();
            $table->date('anniversary_date')->nullable();
            $table->string('timezone')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('background_path')->nullable();
            $table->text('welcome_message')->nullable();
            $table->text('footer_message')->nullable();
            $table->string('counter_heading')->nullable();
            $table->string('cream')->nullable();
            $table->string('pink')->nullable();
            $table->string('sage')->nullable();
            $table->string('forest')->nullable();
            $table->string('plum')->nullable();
            $table->string('gold')->nullable();
            $table->boolean('is_maintenance')->default(false);
            $table->boolean('access_protection_enabled')->default(false);
            $table->string('access_password_hash')->nullable();
            $table->string('password_hint')->nullable();
            $table->string('notify_email')->nullable();
            $table->boolean('is_published')->default(false);
            $table->json('theme_settings')->nullable();
            $table->json('feature_settings')->nullable();
            $table->timestamps();
        });

        Schema::create('invitation_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('acceptance_identifier', 64);
            $table->timestamp('accepted_at');
            $table->timestamp('notification_sent_at')->nullable();
            $table->timestamps();
            $table->unique(['invitation_id', 'acceptance_identifier']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_acceptances');
        Schema::dropIfExists('website_settings');
        Schema::dropIfExists('liner_notes');
        Schema::dropIfExists('final_surprises');
        Schema::dropIfExists('videos');
        Schema::dropIfExists('bouquets');
        Schema::dropIfExists('love_reasons');
        Schema::dropIfExists('memories');
        Schema::dropIfExists('love_letters');
        Schema::dropIfExists('voice_messages');
        Schema::dropIfExists('songs');
        Schema::dropIfExists('invitations');
    }
};
