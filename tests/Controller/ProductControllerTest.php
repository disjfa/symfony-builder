<?php

namespace App\Tests\Controller;

use App\Entity\Product;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ProductControllerTest extends WebTestCase
{
    use ResetDatabaseTrait;

    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private Product $product;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = $this->resetDatabase();
        $this->client->loginUser($this->createUser($this->entityManager));

        $this->product = (new Product())->setName('Blue chair');
        $this->entityManager->persist($this->product);
        $this->entityManager->flush();
    }

    public function testPagesShowTheProduct(): void
    {
        $this->client->request('GET', '/product');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('tbody', 'Blue chair');

        $this->client->request('GET', '/product/'.$this->product->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'Blue chair');

        $this->client->request('GET', '/product/'.$this->product->getId().'/edit');
        self::assertResponseIsSuccessful();
        self::assertInputValueSame('product[name]', 'Blue chair');
    }

    public function testBreadcrumbLeadsBackToTheProduct(): void
    {
        $url = '/product/'.$this->product->getId();
        $crawler = $this->client->request('GET', $url.'/edit');

        $links = $crawler->filter('.breadcrumb a')->each(static fn ($link) => [$link->text(), $link->attr('href')]);
        self::assertSame([['Home', '/home'], ['Products', '/product'], ['Blue chair', $url]], $links);
        self::assertSelectorTextSame('.breadcrumb [aria-current="page"]', 'Edit');
    }

    public function testMalformedUrlIsNotAServerError(): void
    {
        foreach (['page=abc', 'page[]=1', 'sort[]=name', 'tags=wood', 'archived=maybe'] as $query) {
            $this->client->request('GET', '/product?'.$query);
            self::assertLessThan(500, $this->client->getResponse()->getStatusCode(), $query);
        }
    }

    public function testSortHeadersReverseTheCurrentOrder(): void
    {
        foreach (['/product' => 'desc', '/product?direction=desc' => 'asc', '/product?sort=content' => 'asc'] as $url => $next) {
            $header = $this->client->request('GET', $url)->filter('th button')->first();
            self::assertSame(['show', 'name', $next], [$header->attr('data-live-action-param'), $header->attr('data-live-sort-param'), $header->attr('data-live-direction-param')]);
        }
    }

    public function testListAcceptsAnyUrl(): void
    {
        foreach (['page=99', 'page=0', 'page=-1', 'page=999999999', 'sort=id;drop&direction=x', 'tags[]=', 'tags[a][b]=c', 'archived=1&page=5'] as $query) {
            $this->client->request('GET', '/product?'.$query);
            self::assertResponseIsSuccessful($query);
        }

        $this->client->request('GET', '/product?page=99');
        self::assertSelectorTextContains('tbody', 'Blue chair');
    }

    public function testNewPage(): void
    {
        $this->client->request('GET', '/product/new');

        self::assertResponseIsSuccessful();
        self::assertInputValueSame('product[name]', '');
    }

    public function testDeleteKeepsTheRowAndHidesTheProduct(): void
    {
        $url = '/product/'.$this->product->getId();
        $this->client->request('GET', $url);
        $this->client->submitForm('Delete product');

        self::assertResponseRedirects('/product', 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('tbody', 'No products found.');

        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(404);

        $deletedAt = $this->entityManager->getConnection()->fetchOne('SELECT deleted_at FROM product');
        self::assertIsString($deletedAt);
    }

    public function testListOffersAllActions(): void
    {
        $crawler = $this->client->request('GET', '/product');
        $url = '/product/'.$this->product->getId();

        self::assertSame($url.'/edit', $crawler->filter('tbody .btn-group > a')->attr('href'));
        self::assertSame(['Edit', 'Show', 'Delete'], $crawler->filter('tbody .menu-item')->each(static fn ($item) => $item->text()));

        self::assertSelectorExists('dialog [data-live-action-param="delete"]');
    }

    public function testDeleteNeedsAValidCsrfToken(): void
    {
        $this->client->request('POST', '/product/'.$this->product->getId(), ['_token' => 'invalid']);

        $this->client->request('GET', '/product');
        self::assertSelectorTextContains('tbody', 'Blue chair');
    }
}
