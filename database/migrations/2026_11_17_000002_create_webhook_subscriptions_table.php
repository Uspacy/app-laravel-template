<?php

use App\Models\IntegrationConnection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->foreignIdFor(IntegrationConnection::class)->constrained()->cascadeOnDelete();
            $table->uuid('webhook_key')->unique();
            $table->json('events');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_subscriptions');
    }
};
