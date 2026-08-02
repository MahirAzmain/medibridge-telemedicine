<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_integrations', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('google')->unique();
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('account_email')->nullable();
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('scopes')->nullable();
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->string('meeting_provider', 32)->default('google_meet')->after('meeting_room');
            $table->text('meeting_url')->nullable()->after('meeting_provider');
            $table->string('google_event_id')->nullable()->unique()->after('meeting_url');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique(['google_event_id']);
            $table->dropColumn(['meeting_provider', 'meeting_url', 'google_event_id']);
        });

        Schema::dropIfExists('google_integrations');
    }
};
