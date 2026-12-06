<?php

namespace Bone\Test\Paseto;

use Barnacle\Container;
use Barnacle\Exception\NotFoundException;
use Bone\Paseto\Command\KeyCommand;
use Bone\Paseto\PasetoPackage;
use Bone\Paseto\PasetoService;
use Codeception\Test\Unit;
use InvalidArgumentException;

class PasetoPackageTest extends Unit
{
    public function testPackageThrowsNotFoundException()
    {
        $c = new Container();
        $package = new PasetoPackage();
        $this->expectException(NotFoundException::class);
        $package->addToContainer($c);
    }

    public function testPackage()
    {
        $c = new Container();
        $c['bone-paseto'] = [
            'sharedKey' => 'unit-test-key-not-for-production',
        ];
        $package = new PasetoPackage();
        $package->addToContainer($c);
        $this->assertInstanceOf(PasetoService::class, $c->get(PasetoService::class));
    }

    public function testPackageRegistersCommand()
    {
        $c = new Container();
        $package = new PasetoPackage();
        $commands = $package->registerConsoleCommands($c);
        $this->assertIsArray($commands);
        $this->assertCount(1, $commands);
        $this->assertInstanceOf(KeyCommand::class, $commands[0]);
    }

    /**
     * @dataProvider badKeys
     */
    public function testBadSharedKeyThrowsAHelpfulException(array $config, string $expected, ?string $secret)
    {
        $c = new Container();
        $c['bone-paseto'] = $config;
        $package = new PasetoPackage();

        try {
            $package->addToContainer($c);
            $this->fail('No exception for a bad sharedKey');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString($expected, $e->getMessage());
            $this->assertStringContainsString('vendor/bin/bone paseto:key', $e->getMessage());
            if ($secret !== null) {
                $this->assertStringNotContainsString($secret, $e->getMessage());
            }
        }
        $this->assertFalse($c->has(PasetoService::class));
    }

    public static function badKeys(): array
    {
        return [
            'missing' => [[], 'has no `sharedKey`', null],
            'null (unset env variable)' => [['sharedKey' => null], 'has no `sharedKey`', null],
            'not a string' => [['sharedKey' => 12345678], 'must be a string, not int', null],
            'empty' => [['sharedKey' => ''], 'is empty', null],
            'placeholder' => [['sharedKey' => PasetoPackage::PLACEHOLDER_KEY], 'still the placeholder', null],
            'too short' => [['sharedKey' => 'short-secret-key'], 'must be exactly 32 bytes, but it is 16', 'short-secret-key'],
            'too long' => [['sharedKey' => 'a-64-character-hex-key-like-the-one-that-never-worked-0123456789'], 'but it is 64', 'a-64-character-hex-key-like-the-one-that-never-worked-0123456789'],
            '32 characters but 64 bytes' => [['sharedKey' => str_repeat('é', 32)], 'but it is 64', null],
        ];
    }

    public function testCheckSharedKeyReturnsAValidKey()
    {
        $this->assertSame('unit-test-key-not-for-production', PasetoPackage::checkSharedKey('unit-test-key-not-for-production'));
    }

    public function testDefaultSettingsShipThePlaceholderNotAUsableKey()
    {
        $settings = require (new PasetoPackage())->getSettingsFileName();
        $this->assertSame(PasetoPackage::PLACEHOLDER_KEY, $settings['bone-paseto']['sharedKey']);
        $this->expectException(InvalidArgumentException::class);
        PasetoPackage::checkSharedKey($settings['bone-paseto']['sharedKey']);
    }
}
