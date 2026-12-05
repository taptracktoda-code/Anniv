<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitation_acceptances', function (Blueprint $table) {
            $table->timestamp('date_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invitation_acceptances', function (Blueprint $table) {
            $table->dropColumn('date_accepted_at');
        });
    }
};
