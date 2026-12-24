<?php

namespace App\Tests\Command;

use App\Tests\ResetDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class MakeAdminCommandTest extends KernelTestCase
{
    use ResetDatabaseTrait;

    public function testGivesTheRoleToAnExistingUser(): void
    {
        self::bootKernel();
        $entityManager = $this->resetDatabase();
        $user = $this->createUser($entityManager);
        $tester = new CommandTester(new Application(self::$kernel)->find('app:user:make-admin'));

        self::assertSame(Command::FAILURE, $tester->execute(['email' => 'unknown@example.com']));
        self::assertSame(Command::SUCCESS, $tester->execute(['email' => $user->getEmail()]));

        $entityManager->refresh($user);
        self::assertContains('ROLE_ADMIN', $user->getRoles());
    }
}
