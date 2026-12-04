<?php

namespace App\Events;

use App\Models\Device;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeviceFeedUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param string $uid UID del dispositivo
     * @param string $reason Motivo o acción causante (ej: post.published, post.updated, channel.sync)
     */
    public function __construct(
        public string $uid,
        public string $reason = 'publication.updated'
    ) {}

    /**
     * Canal público del dispositivo.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('devices.' . $this->uid),
        ];
    }

    /**
     * Nombre del evento que escuchará el cliente.
     */
    public function broadcastAs(): string
    {
        return 'publication.updated';
    }

    /**
     * Payload ligero: avisa cambio para que el dispositivo haga GET /api/device/feed/{uid}.
     */
    public function broadcastWith(): array
    {
        return [
            'uid' => $this->uid,
            'reason' => $this->reason,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
