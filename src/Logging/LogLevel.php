<?php

declare(strict_types=1);

namespace Lumina\Logging;

enum LogLevel: string
{
    case Debug = 'DEBUG';
    case Info = 'INFO';
    case Warning = 'WARNING';
    case Error = 'ERROR';
    case Critical = 'CRITICAL';
}
