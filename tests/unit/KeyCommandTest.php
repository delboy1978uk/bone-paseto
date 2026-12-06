<?php

namespace Bone\Test\Paseto;

use Bone\Paseto\Command\KeyCommand;
use Codeception\Test\Unit;
use ParagonIE\Paseto\Keys\SymmetricKey;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class KeyCommandTest extends Unit
{
    public function testCommandOutput()
    {
        $command = new KeyCommand();
        $input = new ArrayInput([]);
        $output = new BufferedOutput();
        $command->run($input, $output);

        $result = $output->fetch();
        $this->assertSame(33, strlen($result)); // 32 chars + newline
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9+\/]+\n$/', $result);
    }

    public function testCommandOutputAcceptedBySymmetricKey()
    {
        $command = new KeyCommand();
        $input = new ArrayInput([]);
        $output = new BufferedOutput();
        $command->run($input, $output);

        $result = trim($output->fetch());
        $this->assertNotNull(new SymmetricKey($result));
    }
}
