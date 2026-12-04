<?php

namespace App\Services;

use App\Events\DeviceFeedUpdated;
use App\Models\Device;
use Illuminate\Support\Collection;

class DeviceNotificationService
{
    /**
     * Notificar a dispositivos asociados a canales específicos.
     * Solo notifica a dispositivos existentes y activos.
     *
     * @param array|int|Collection $channelIds
     * @param string $reason
     */
    public static function notifyDevicesByChannels(array|int|Collection $channelIds, string $reason = 'publication.updated'): void
    {
        $ids = is_iterable($channelIds) ? collect($channelIds)->flatten()->filter()->unique()->toArray() : [$channelIds];

        if (empty($ids)) {
            return;
        }

        $devices = Device::query()
            ->where('is_active', true)
            ->whereHas('channels', fn($query) => $query->whereIn('channels.id', $ids))
            ->get(['id', 'uid']);

        foreach ($devices as $device) {
            broadcast(new DeviceFeedUpdated($device->uid, $reason));
        }
    }

    /**
     * Notificar a un dispositivo puntual por modelo o UID si está activo.
     */
    public static function notifyDevice(Device|string $device, string $reason = 'channel.synced'): void
    {
        if (is_string($device)) {
            $device = Device::where('uid', $device)->where('is_active', true)->first();
        }

        if ($device && $device->is_active) {
            broadcast(new DeviceFeedUpdated($device->uid, $reason));
        }
    }
}
