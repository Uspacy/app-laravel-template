<?php

namespace App\Enums;

enum ConnectionStatus: string
{
    case NOT_CONNECTED = 'not_connected';
    case CONNECTED = 'connected';
    case CONNECTION_ERROR = 'connection_error';
}
