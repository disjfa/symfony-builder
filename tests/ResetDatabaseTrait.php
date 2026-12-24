<?php

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

trait ResetDatabaseTrait
{
    private function resetDatabase(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        return $entityManager;
    }

    private function createUser(EntityManagerInterface $entityManager): User
    {
        $user = new User('jamie@example.com');
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
