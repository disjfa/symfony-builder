<?php

namespace App\Tests\Command;

use App\Entity\User;
use App\Tests\ResetDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class LoginLinkCommandTest extends WebTestCase
{
    use ResetDatabaseTrait;

    public function testPrintsAWorkingLinkAndCreatesTheUser(): void
    {
        $client = self::createClient();
        $entityManager = $this->resetDatabase();

        $tester = new CommandTester(new Application(self::$kernel)->find('app:login-link'));
        $tester->execute(['email' => 'New@Example.com']);
        $tester->assertCommandIsSuccessful();
        self::assertNotNull($entityManager->getRepository(User::class)->findOneBy(['email' => 'new@example.com']));

        $client->request('GET', trim($tester->getDisplay()));
        $client->submitForm('Log in');
        self::assertResponseRedirects('/home');
    }
}
