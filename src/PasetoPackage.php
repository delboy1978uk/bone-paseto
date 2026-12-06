<?php declare(strict_types=1);

namespace Bone\Paseto;

use Barnacle\Container;
use Barnacle\Exception\NotFoundException;
use Barnacle\RegistrationInterface;
use Bone\Console\Command;
use Bone\Console\CommandRegistrationInterface;
use Bone\Contracts\Container\DefaultSettingsProviderInterface;
use Bone\Contracts\Container\PostInstallProviderInterface;
use Bone\Paseto\Command\KeyCommand;
use InvalidArgumentException;
use ParagonIE\Paseto\Keys\SymmetricKey;
use Symfony\Component\Console\Style\SymfonyStyle;

class PasetoPackage implements RegistrationInterface, DefaultSettingsProviderInterface, CommandRegistrationInterface, PostInstallProviderInterface
{
    /** The placeholder in data/config/bone-paseto.php: not a usable key, on purpose. */
    public const PLACEHOLDER_KEY = 'change-me';

    /** Paseto v4 local keys are exactly 32 bytes. */
    public const KEY_BYTES = 32;

    /** The example key older versions shipped in their README and default settings: public, so never safe to use. */
    public const PUBLIC_EXAMPLE_KEY = 'tH1rtYtw0Ch4r4ct3rPasswordBlahXx';

    /** A `'sharedKey' => …` entry: its value is a quoted string when it is one, else everything up to a comma or the end of the line. */
    private const SHARED_KEY_ENTRY = '#([\'"])sharedKey\1\s*=>\s*(?<value>([\'"])[^\'"\n]*\3|[^,\n]+)#';

    /** A plain single- or double-quoted string literal, without interpolation or escapes. */
    private const STRING_LITERAL = '#^([\'"])(?<key>[^\'"\\\\$]*)\1$#';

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

    /**
     * After the installer copied the default settings into the app's config/ folder: put a freshly
     * generated sharedKey in place of the placeholder (#313).
     */
    public function postInstall(Command $command, SymfonyStyle $io): void
    {
        $this->installSharedKey('config/' . \basename($this->getSettingsFileName()), $io);
    }

    /**
     * Writes a new key into $configFile when its sharedKey is the placeholder or any other literal that
     * can't be a key in use (not exactly 32 bytes, so the app couldn't have started with it). A valid
     * key is never replaced: that would invalidate every token. A key read from the environment (or any
     * other expression) is left alone. The new key is never printed.
     */
    public function installSharedKey(string $configFile, SymfonyStyle $io): void
    {
        $generate = 'Generate a key with `vendor/bin/bone paseto:key`.';

        if (!\is_file($configFile)) {
            $io->warning("There is no $configFile, so no sharedKey was written. Add the bone-paseto settings there. $generate");

            return;
        }

        $config = (string) \file_get_contents($configFile);

        if (!\preg_match(self::SHARED_KEY_ENTRY, $config, $entry)) {
            $io->warning("$configFile has no 'sharedKey' entry, so none was written. $generate");

            return;
        }

        $value = \trim($entry['value']);

        if (!\preg_match(self::STRING_LITERAL, $value, $literal)) {
            $io->note("$configFile reads the sharedKey from code ($value), probably the environment, so it was left alone. $generate");

            return;
        }

        $current = $literal['key'];

        if ($current === self::PUBLIC_EXAMPLE_KEY) {
            $io->warning("$configFile uses the public example sharedKey from old bone-paseto versions. It was left alone, because replacing a key in use invalidates every token, but it is not secret: rotate it. $generate");

            return;
        }

        if ($current !== self::PLACEHOLDER_KEY && \strlen($current) === self::KEY_BYTES) {
            $io->warning("$configFile already has a sharedKey, so it was left alone (replacing a key in use would invalidate every token).");

            return;
        }

        $key = (new KeyGenerator())->generateKey();
        $quote = $literal[1];
        $replaced = \preg_replace_callback(
            self::SHARED_KEY_ENTRY,
            fn (array $m): string => \str_replace($m['value'], $quote . $key . $quote, $m[0]),
            $config,
            1
        );
        \file_put_contents($configFile, $replaced);
        $io->success("Wrote a newly generated sharedKey to $configFile.");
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
