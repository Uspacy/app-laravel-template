<?php

use App\Models\IntegrationConnection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meeting_recordings', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->foreignIdFor(IntegrationConnection::class)->constrained()->cascadeOnDelete();
            $table->string('external_id');
            $table->string('external_url')->nullable();
            $table->string('conference_id')->index();
            $table->longText('summary')->nullable();
            $table->longText('transcript')->nullable();
            $table->unsignedBigInteger('activity_id')->nullable();
            $table->json('raw');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_recordings');
    }
};
