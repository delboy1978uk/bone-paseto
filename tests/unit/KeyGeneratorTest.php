<?php

namespace Bone\Test\Paseto;

use Bone\Paseto\KeyGenerator;
use Codeception\Test\Unit;
use ParagonIE\Paseto\Keys\SymmetricKey;

class KeyGeneratorTest extends Unit
{
    public function testGenerateKeyLength()
    {
        $generator = new KeyGenerator();
        $key = $generator->generateKey();
        $this->assertSame(32, strlen($key));
    }

    public function testGenerateKeyCharacters()
    {
        $generator = new KeyGenerator();
        $key = $generator->generateKey();
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9+\/]+$/', $key);
    }

    public function testGenerateKeyAcceptedBySymmetricKey()
    {
        $generator = new KeyGenerator();
        $key = $generator->generateKey();
        $this->assertNotNull(new SymmetricKey($key));
    }

    public function testGenerateKeyDifferentEachTime()
    {
        $generator = new KeyGenerator();
        $key1 = $generator->generateKey();
        $key2 = $generator->generateKey();
        $this->assertNotSame($key1, $key2);
    }
}
