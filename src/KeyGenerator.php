<?php declare(strict_types=1);

namespace Bone\Paseto;

class KeyGenerator
{
    public function generateKey(): string
    {
        return rtrim(base64_encode(random_bytes(24)), '=');
    }
}
