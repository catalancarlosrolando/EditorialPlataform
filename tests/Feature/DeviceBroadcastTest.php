<?php

use App\Events\DeviceFeedUpdated;
use App\Models\Device;
use App\Models\Channel;
use App\Services\DeviceNotificationService;
use Illuminate\Support\Facades\Event;

test('DeviceFeedUpdated se emite en canal publico correcto devices.{uid}', function () {
    $event = new DeviceFeedUpdated('DC123456', 'publication.updated');

    expect($event->broadcastOn()[0]->name)->toBe('devices.DC123456');
    expect($event->broadcastAs())->toBe('publication.updated');
    expect($event->broadcastWith()['uid'])->toBe('DC123456');
});

test('DeviceNotificationService notifica unicamente a dispositivos activos', function () {
    Event::fake([DeviceFeedUpdated::class]);

    $channel = Channel::create([
        'name' => 'Canal Test',
        'type' => \App\Enums\ChannelType::DEPARTMENT->value,
        'is_active' => true,
    ]);

    $activeDevice = Device::create([
        'uid' => 'DC111111',
        'is_active' => true,
    ]);
    $activeDevice->channels()->attach($channel->id);

    $inactiveDevice = Device::create([
        'uid' => 'DC222222',
        'is_active' => false,
    ]);
    $inactiveDevice->channels()->attach($channel->id);

    DeviceNotificationService::notifyDevicesByChannels([$channel->id]);

    Event::assertDispatched(DeviceFeedUpdated::class, function ($event) use ($activeDevice) {
        return $event->uid === $activeDevice->uid;
    });

    Event::assertNotDispatched(DeviceFeedUpdated::class, function ($event) use ($inactiveDevice) {
        return $event->uid === $inactiveDevice->uid;
    });
});
