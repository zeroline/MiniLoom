<?php

namespace zeroline\MiniLoom\Helper;

function extension_loaded(string $extension): bool
{
    return false;
}

namespace zeroline\MiniLoom\Security\Encryption\OpenSSL;

function extension_loaded(string $extension): bool
{
    return false;
}

namespace zeroline\MiniLoom\Modules\JobManagement\Commands;

function extension_loaded(string $extension): bool
{
    return false;
}

namespace zeroline\MiniLoom\Data\Validation;

function function_exists(string $function): bool
{
    return $function === 'bcmod' ? false : \function_exists($function);
}
