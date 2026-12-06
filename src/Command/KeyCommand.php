<?php declare(strict_types=1);

namespace Bone\Paseto\Command;

use Bone\Console\Command;
use Bone\Paseto\KeyGenerator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class KeyCommand extends Command
{
    public function __construct()
    {
        parent::__construct('paseto:key');
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $key = (new KeyGenerator())->generateKey();
        $output->write($key . PHP_EOL);
        return 0;
    }
}
