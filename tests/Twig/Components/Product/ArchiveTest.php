<?php

namespace App\Tests\Twig\Components\Product;

use App\Entity\Product;
use App\Entity\Tag;
use App\Entity\User;
use App\Tests\ResetDatabaseTrait;
use App\Twig\Components\Product\Index;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

final class ArchiveTest extends WebTestCase
{
    use InteractsWithLiveComponents;
    use ResetDatabaseTrait;

    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private User $user;
    private Product $archived;
    private Product $active;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = $this->resetDatabase();
        $this->user = $this->createUser($this->entityManager);
        $this->client->loginUser($this->user);

        $this->archived = (new Product())->setName('Blue chair')->setDeletedAt(new \DateTime())->addTag(new Tag('wood', 'wood'));
        $this->active = (new Product())->setName('Red chair');
        $this->entityManager->persist($this->archived);
        $this->entityManager->persist($this->active);
        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    public function testUrlOpensTheArchive(): void
    {
        $this->client->request('GET', '/product?archived=1');

        self::assertSelectorTextContains('tbody', 'Blue chair');
        self::assertSelectorTextContains('tbody', 'wood');
        self::assertSelectorTextNotContains('tbody', 'Red chair');
    }

    public function testNavMarksTheCurrentList(): void
    {
        foreach (['/product' => 'Active', '/product?archived=1' => 'Archive'] as $url => $label) {
            $this->client->request('GET', $url);
            self::assertSelectorCount(1, '.nav-underline [aria-current="page"]');
            self::assertSelectorTextSame('.nav-underline .active[aria-current="page"]', $label);
        }
    }

    public function testDeleteMovesTheProductToTheArchive(): void
    {
        $html = $this->call('delete', $this->active);

        self::assertStringContainsString('No products found.', $html);
        self::assertSame(['Blue chair', 'Red chair'], $this->names('deleted_at IS NOT NULL'));
    }

    public function testRestorePutsTheProductBack(): void
    {
        $html = $this->call('restore', $this->archived, archived: true);

        self::assertStringContainsString('The archive is empty.', $html);
        self::assertSame(['Blue chair', 'Red chair'], $this->names('deleted_at IS NULL'));
    }

    public function testAUserCantDeletePermanently(): void
    {
        $this->client->request('GET', '/product?archived=1');
        self::assertSelectorNotExists('[data-live-action-param="purge"]');

        try {
            $this->call('purge', $this->archived, archived: true);
            self::fail('The purge action needs an admin.');
        } catch (AccessDeniedException) {
        }

        self::assertSame(['Blue chair', 'Red chair'], $this->names());
    }

    public function testAnAdminDeletesPermanently(): void
    {
        $this->makeAdmin();
        $this->client->request('GET', '/product?archived=1');
        self::assertSelectorExists('dialog [data-live-action-param="purge"]');

        $this->call('purge', $this->archived, archived: true);

        self::assertSame(['Red chair'], $this->names());
    }

    public function testPurgeSkipsAnActiveProduct(): void
    {
        $this->makeAdmin();

        $this->call('purge', $this->active, archived: true);

        self::assertSame(['Blue chair', 'Red chair'], $this->names());
    }

    public function testActionSkipsAProductThatNoLongerExists(): void
    {
        $component = $this->component();
        $component->call('delete', ['id' => (string) Uuid::v7()]);

        self::assertStringContainsString('Red chair', (string) $component->render());
    }

    private function component(bool $archived = false): TestLiveComponent
    {
        return $this->createLiveComponent(Index::class, ['archived' => $archived], $this->client)->actingAs($this->user);
    }

    private function call(string $action, Product $product, bool $archived = false): string
    {
        $component = $this->component($archived);
        $component->call($action, ['id' => (string) $product->getId()]);

        return (string) $component->render();
    }

    private function makeAdmin(): void
    {
        $this->user = $this->entityManager->find(User::class, $this->user->getId());
        $this->user->setRoles(['ROLE_ADMIN']);
        $this->entityManager->flush();
        $this->client->loginUser($this->user);
    }

    private function names(string $where = '1 = 1'): array
    {
        return $this->entityManager->getConnection()->fetchFirstColumn('SELECT name FROM product WHERE '.$where.' ORDER BY name');
    }
}
