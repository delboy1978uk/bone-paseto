<?php

namespace Bone\Test\Paseto;

use Bone\Contracts\Container\PostInstallProviderInterface;
use Bone\Paseto\Command\KeyCommand;
use Bone\Paseto\PasetoPackage;
use Codeception\Test\Unit;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

class PostInstallTest extends Unit
{
    private string $dir;
    private string $file;
    private BufferedOutput $output;
    private SymfonyStyle $io;

    protected function _before()
    {
        $this->dir = sys_get_temp_dir() . '/bone-paseto-' . bin2hex(random_bytes(6));
        mkdir($this->dir . '/config', 0777, true);
        $this->file = $this->dir . '/config/bone-paseto.php';
        $this->output = new BufferedOutput();
        $this->io = new SymfonyStyle(new ArrayInput([]), $this->output);
    }

    protected function _after()
    {
        @unlink($this->file);
        @rmdir($this->dir . '/config');
        @rmdir($this->dir);
    }

    private function config(string $value): string
    {
        return "<?php\n\nreturn [\n    'bone-paseto' => [\n        'sharedKey' => $value,\n    ],\n];\n";
    }

    /** What was printed, with SymfonyStyle's line wrapping and box padding collapsed to single spaces. */
    private function said(): string
    {
        return preg_replace('/\s+/', ' ', $this->output->fetch());
    }

    private function sharedKeyIn(string $file): mixed
    {
        return (require $file)['bone-paseto']['sharedKey'];
    }

    public function testPackageIsAPostInstallProvider()
    {
        $this->assertInstanceOf(PostInstallProviderInterface::class, new PasetoPackage());
    }

    public function testThePlaceholderFromTheDefaultSettingsIsReplaced()
    {
        $default = file_get_contents((new PasetoPackage())->getSettingsFileName());
        file_put_contents($this->file, $default);

        (new PasetoPackage())->installSharedKey($this->file, $this->io);

        $key = $this->sharedKeyIn($this->file);
        $this->assertSame($key, PasetoPackage::checkSharedKey($key));
        $after = file_get_contents($this->file);
        $this->assertSame(str_replace("'change-me'", "'$key'", $default), $after, 'only the value changes; comments stay');
        $output = $this->said();
        $this->assertStringContainsString('Wrote a newly generated sharedKey', $output);
        $this->assertStringNotContainsString($key, $output);
    }

    public function testADoubleQuotedPlaceholderKeepsItsQuotes()
    {
        file_put_contents($this->file, $this->config('"change-me"'));

        (new PasetoPackage())->installSharedKey($this->file, $this->io);

        $key = $this->sharedKeyIn($this->file);
        $this->assertSame(PasetoPackage::KEY_BYTES, strlen($key));
        $this->assertStringContainsString("'sharedKey' => \"$key\",", file_get_contents($this->file));
    }

    public function testAPlaceholderWithACommentAndNoCommaIsReplaced()
    {
        file_put_contents($this->file, "<?php\nreturn ['bone-paseto' => ['sharedKey' => 'change-me' // set me\n]];\n");

        (new PasetoPackage())->installSharedKey($this->file, $this->io);

        $this->assertSame(PasetoPackage::KEY_BYTES, strlen($this->sharedKeyIn($this->file)));
        $this->assertStringContainsString('// set me', file_get_contents($this->file));
    }

    public function testAnUnusableLiteralIsReplacedBecauseNoAppCouldHaveRunOnIt()
    {
        file_put_contents($this->file, $this->config("'generated-key'"));

        (new PasetoPackage())->installSharedKey($this->file, $this->io);

        $this->assertSame(PasetoPackage::KEY_BYTES, strlen($this->sharedKeyIn($this->file)));
    }

    public function testAnExistingKeyIsKept()
    {
        $contents = $this->config("'unit-test-key-not-for-production'");
        file_put_contents($this->file, $contents);

        (new PasetoPackage())->installSharedKey($this->file, $this->io);

        $this->assertSame($contents, file_get_contents($this->file));
        $this->assertStringContainsString('already has a sharedKey', $this->said());
    }

    public function testThePublicExampleKeyIsKeptButFlagged()
    {
        $contents = $this->config("'" . PasetoPackage::PUBLIC_EXAMPLE_KEY . "'");
        file_put_contents($this->file, $contents);

        (new PasetoPackage())->installSharedKey($this->file, $this->io);

        $this->assertSame($contents, file_get_contents($this->file));
        $output = $this->said();
        $this->assertStringContainsString('public example sharedKey', $output);
        $this->assertStringContainsString('rotate', $output);
    }

    public function testAKeyFromTheEnvironmentIsLeftAlone()
    {
        foreach (["\$_ENV['PASETO_SHARED_KEY'] ?? null", "getenv('PASETO_SHARED_KEY')", '"$key"'] as $value) {
            $contents = $this->config($value);
            file_put_contents($this->file, $contents);

            (new PasetoPackage())->installSharedKey($this->file, $this->io);

            $this->assertSame($contents, file_get_contents($this->file), $value);
            $this->assertStringContainsString('vendor/bin/bone paseto:key', $this->said(), $value);
        }
    }

    public function testAConfigWithoutASharedKeyIsLeftAlone()
    {
        $contents = "<?php\nreturn ['bone-paseto' => []];\n";
        file_put_contents($this->file, $contents);

        (new PasetoPackage())->installSharedKey($this->file, $this->io);

        $this->assertSame($contents, file_get_contents($this->file));
        $this->assertStringContainsString("has no 'sharedKey' entry", $this->said());
    }

    public function testAMissingConfigFileIsNotCreated()
    {
        (new PasetoPackage())->installSharedKey($this->file, $this->io);

        $this->assertFileDoesNotExist($this->file);
        $this->assertStringContainsString('There is no', $this->said());
    }

    public function testPostInstallWritesTheAppsConfigCopy()
    {
        file_put_contents($this->file, file_get_contents((new PasetoPackage())->getSettingsFileName()));
        $cwd = getcwd();
        chdir($this->dir);

        try {
            (new PasetoPackage())->postInstall(new KeyCommand(), $this->io);
        } finally {
            chdir($cwd);
        }

        $this->assertSame(PasetoPackage::KEY_BYTES, strlen($this->sharedKeyIn($this->file)));
    }
}
