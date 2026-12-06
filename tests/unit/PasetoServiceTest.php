<?php

namespace Bone\Test\Paseto;

use Barnacle\Container;
use Barnacle\Exception\NotFoundException;
use Bone\Paseto\PasetoPackage;
use Bone\Paseto\PasetoService;
use Codeception\Test\Unit;
use ParagonIE\Paseto\JsonToken;

class PasetoServiceTest extends Unit
{
    public function testEncryptAndDecrypt()
    {
        $c = new Container();
        $c['bone-paseto'] = [
            'sharedKey' => 'unit-test-key-not-for-production',
        ];
        $package = new PasetoPackage();
        $package->addToContainer($c);
        /** @var PasetoService $service */
        $service = $c->get(PasetoService::class);
        $token = $service->encryptToken(['some' => 'data']);
        $this->assertIsString($token);
        $token = $service->decryptToken($token);
        $this->assertInstanceOf(JsonToken::class, $token);
        $array = $token->getClaims();
        $this->assertIsArray($array);
        $this->assertArrayHasKey('some', $array);
        $this->assertEquals('data', $array['some']);
    }
}
