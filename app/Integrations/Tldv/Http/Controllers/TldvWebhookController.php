<?php

namespace App\Integrations\Tldv\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Integrations\Tldv\Models\TldvConnection;
use App\Models\WebhookSubscription;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class TldvWebhookController extends Controller
{
    public function handle(Request $request, WebhookSubscription $webhookSubscription): Response
    {
        $connection = $webhookSubscription->integrationConnection;

        if (! $connection instanceof TldvConnection) {
            \abort(404);
        }

        Log::info('tl;dv webhook received', ['connection_id' => $connection->id, 'payload' => $request->all()]);

        return \response()->noContent(200);
    }
}
