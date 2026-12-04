<?php

use App\Models\Device;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Autorización para dispositivos que deseen unirse a canales de dispositivo
Broadcast::channel('devices.{uid}', function ($user = null, $uid = null) {
    return Device::where('uid', $uid)->where('is_active', true)->exists();
});

