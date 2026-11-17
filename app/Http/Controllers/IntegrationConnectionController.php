<?php

namespace App\Http\Controllers;

use App\Http\Requests\IntegrationConnectionRequest;
use App\Http\Resources\IntegrationConnectionResource;
use App\Models\IntegrationConnection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class IntegrationConnectionController extends Controller
{
    public function index(): ResourceCollection
    {
        return IntegrationConnectionResource::collection(\portal()->integrationConnections()->with('webhookSubscriptions')->get());
    }

    public function store(IntegrationConnectionRequest $request): JsonResource
    {
        $connection = DB::transaction(function () use ($request): IntegrationConnection {
            $class = IntegrationConnection::modelFor(\integration());
            $connection = $this->applyInput(new $class, $request);

            \portal()->integrationConnections()->save($connection);

            return $connection;
        });

        return new IntegrationConnectionResource($connection->load('webhookSubscriptions'));
    }

    public function show(string $connection): JsonResource
    {
        return new IntegrationConnectionResource($this->find($connection));
    }

    public function update(IntegrationConnectionRequest $request, string $connection): JsonResource
    {
        $model = $this->applyInput($this->find($connection), $request);
        $model->save();

        return new IntegrationConnectionResource($model);
    }

    public function destroy(string $connection): Response
    {
        $this->find($connection)->delete();

        return \response()->noContent();
    }

    private function find(string $id): IntegrationConnection
    {
        return \portal()->integrationConnections()->with('webhookSubscriptions')->findOrFail($id);
    }

    private function applyInput(IntegrationConnection $connection, IntegrationConnectionRequest $request): IntegrationConnection
    {
        if ($request->has('name')) {
            $connection->name = $request->validated('name');
        }

        if ($request->has('settings')) {
            $connection->settings = $connection->settings::fromArray([
                ...$connection->settings->toArray(),
                ...$request->validated('settings', []),
            ]);
        }

        return $connection;
    }
}
