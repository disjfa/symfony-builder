<?php

namespace App\Tests\Autocomplete;

use App\Entity\Product;
use App\Entity\Tag;
use App\Tests\ResetDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TagAutocompleterTest extends WebTestCase
{
    use ResetDatabaseTrait;

    public function testSuggestsMatchingTags(): void
    {
        $client = self::createClient();
        $entityManager = $this->resetDatabase();
        $entityManager->persist((new Product())->setName('Cup')->addTag(new Tag('Café', 'cafe')));
        $entityManager->persist(new Tag('Garden', 'garden'));
        $entityManager->flush();

        $client->request('GET', '/autocomplete/tag?query=CAF');
        self::assertResponseRedirects('/login');

        $client->loginUser($this->createUser($entityManager));
        $client->request('GET', '/autocomplete/tag?query=CAF');

        self::assertResponseIsSuccessful();
        $results = json_decode($client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['results'];
        self::assertSame([['value' => 'Café', 'text' => 'Café']], $results);
    }
}
