<?php

use Illuminate\Support\Facades\Broadcast;

/*
 * Canal privado por usuário – usado pelo evento NewNotification.
 * O Flutter se inscreve em: private-App.Models.User.{uuid}
 */
Broadcast::channel('App.Models.User.{id}', function ($user, string $id) {
    return (string) $user->id === $id;
}, ['guards' => ['sanctum']]);
