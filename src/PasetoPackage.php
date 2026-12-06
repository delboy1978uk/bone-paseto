<?php declare(strict_types=1);

namespace Bone\Paseto;

use Barnacle\Container;
use Barnacle\Exception\NotFoundException;
use Barnacle\RegistrationInterface;
use Bone\Console\CommandRegistrationInterface;
use Bone\Contracts\Container\DefaultSettingsProviderInterface;
use Bone\Paseto\Command\KeyCommand;
use InvalidArgumentException;
use ParagonIE\Paseto\Keys\SymmetricKey;

class PasetoPackage implements RegistrationInterface, DefaultSettingsProviderInterface, CommandRegistrationInterface
{
    /** The placeholder in data/config/bone-paseto.php: not a usable key, on purpose. */
    public const PLACEHOLDER_KEY = 'change-me';

    /** Paseto v4 local keys are exactly 32 bytes. */
    public const KEY_BYTES = 32;

    public function addToContainer(Container $c): void
    {
        if (!$c->has('bone-paseto')) {
            throw new NotFoundException('Please add a bone-paseto array config with a key `sharedKey`');
        }

        $config = $c->get('bone-paseto');
        $sharedKey = \is_array($config) && \array_key_exists('sharedKey', $config) ? $config['sharedKey'] : null;
        $c[SymmetricKey::class] = new SymmetricKey(self::checkSharedKey($sharedKey));

        $c[PasetoService::class] = $c->factory(function (Container $c) {
            $key = $c->get(SymmetricKey::class);

            return new PasetoService($key);
        });
    }

    /**
     * Fails early, with a message that says what is wrong and how to fix it, instead of deep inside
     * Paragonie ("Invalid key length", or a TypeError for null). Never includes the key itself.
     *
     * @throws InvalidArgumentException
     */
    public static function checkSharedKey(mixed $sharedKey): string
    {
        $fix = 'generate one with `vendor/bin/bone paseto:key`';

        if ($sharedKey === null) {
            throw new InvalidArgumentException("The bone-paseto config has no `sharedKey` (an unset environment variable?): $fix");
        }

        if (!\is_string($sharedKey)) {
            throw new InvalidArgumentException('The bone-paseto `sharedKey` must be a string, not ' . \get_debug_type($sharedKey) . ": $fix");
        }

        if ($sharedKey === '') {
            throw new InvalidArgumentException("The bone-paseto `sharedKey` is empty (an unset environment variable?): $fix");
        }

        if ($sharedKey === self::PLACEHOLDER_KEY) {
            throw new InvalidArgumentException("The bone-paseto `sharedKey` is still the placeholder from the default settings: $fix");
        }

        $length = \strlen($sharedKey);

        if ($length !== self::KEY_BYTES) {
            throw new InvalidArgumentException('The bone-paseto `sharedKey` must be exactly ' . self::KEY_BYTES . " bytes, but it is $length: $fix");
        }

        return $sharedKey;
    }

    public function getSettingsFileName(): string
    {
        return __DIR__ . '/../data/config/bone-paseto.php';
    }

    public function registerConsoleCommands(Container $c): array
    {
        return [new KeyCommand()];
    }
}
