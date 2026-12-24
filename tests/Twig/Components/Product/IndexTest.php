<?php

namespace App\Tests\Twig\Components\Product;

use App\Entity\Product;
use App\Entity\Tag;
use App\Tests\ResetDatabaseTrait;
use App\Twig\Components\Product\Index;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

final class IndexTest extends KernelTestCase
{
    use InteractsWithLiveComponents;
    use ResetDatabaseTrait;

    public function testSortByNameReversesTheOrder(): void
    {
        $entityManager = $this->resetDatabase();
        $entityManager->persist((new Product())->setName('Blue chair'));
        $entityManager->persist((new Product())->setName('Red chair'));
        $entityManager->flush();

        $component = $this->createLiveComponent(Index::class)->actingAs($this->createUser($entityManager));
        self::assertMatchesRegularExpression('/Blue chair.*Red chair/s', (string) $component->render());

        $component->call('show', ['archived' => 0, 'sort' => 'name', 'direction' => 'desc']);
        self::assertMatchesRegularExpression('/Red chair.*Blue chair/s', (string) $component->render());
    }

    public function testPagination(): void
    {
        $entityManager = $this->resetDatabase();
        foreach (range(1, 21) as $i) {
            $entityManager->persist((new Product())->setName(\sprintf('Chair %02d', $i))->addTag(new Tag("a$i", "a$i"))->addTag(new Tag("b$i", "b$i")));
        }
        $entityManager->flush();
        $entityManager->clear();
        $component = $this->createLiveComponent(Index::class)->actingAs($this->createUser($entityManager));
        self::assertCount(20, $component->render()->crawler()->filter('tbody tr'));

        $component->call('goToPage', ['page' => 2]);
        $rows = $component->render()->crawler()->filter('tbody tr');
        self::assertCount(1, $rows);
        self::assertStringContainsString('Chair 21', $rows->text());

        $id = substr($rows->attr('id'), \strlen('product-'));
        $component->call('delete', ['id' => $id]);
        self::assertCount(20, $component->render()->crawler()->filter('tbody tr'), 'The list leaves a page that became empty.');
        self::assertSame(1, $component->component()->page);
    }

    public function testArchiveHasPages(): void
    {
        $entityManager = $this->resetDatabase();
        foreach (range(1, 21) as $day) {
            $entityManager->persist((new Product())->setName("Chair $day")->setDeletedAt(new \DateTime("-$day days"))->addTag(new Tag("a$day", "a$day"))->addTag(new Tag("b$day", "b$day")));
        }
        $entityManager->persist((new Product())->setName('Active chair'));
        $entityManager->flush();
        $entityManager->clear();
        $component = $this->createLiveComponent(Index::class)->actingAs($this->createUser($entityManager));

        self::assertCount(20, $this->names($component->call('show', ['archived' => 1, 'sort' => 'deleted_at', 'direction' => 'desc'])));
        self::assertSame(['Chair 21'], $this->names($component->call('goToPage', ['page' => 2])));
    }

    public function testSearchInNameAndContent(): void
    {
        $entityManager = $this->resetDatabase();
        $entityManager->persist((new Product())->setName('Blue chair')->setContent('Oak'));
        $entityManager->persist((new Product())->setName('Table')->setContent('Seats six, 100% oak'));
        $entityManager->persist((new Product())->setName('Old chair')->setDeletedAt(new \DateTime()));
        $entityManager->flush();
        $component = $this->createLiveComponent(Index::class)->actingAs($this->createUser($entityManager));

        self::assertSame(['Blue chair'], $this->names($component->set('search', 'CHAIR')));
        self::assertSame(['Blue chair', 'Table'], $this->names($component->set('search', 'oak')));
        self::assertSame(['Table'], $this->names($component->set('search', '%')));
        self::assertSame([], $this->names($component->set('search', 'c_air')));
        self::assertSame(['Blue chair', 'Table'], $this->names($component->set('search', '')));
    }

    public function testFilterOnTagsNeedsAllTags(): void
    {
        $entityManager = $this->resetDatabase();
        $wood = new Tag('Wood', 'wood');
        $garden = new Tag('Garden', 'garden');
        $entityManager->persist((new Product())->setName('Blue chair')->addTag($wood)->addTag($garden));
        $entityManager->persist((new Product())->setName('Red chair')->addTag($wood));
        $entityManager->persist((new Product())->setName('Old chair')->addTag($garden)->setDeletedAt(new \DateTime()));
        $entityManager->flush();
        $entityManager->clear();
        $component = $this->createLiveComponent(Index::class)->actingAs($this->createUser($entityManager));

        self::assertSame(['Blue chair', 'Red chair'], $this->names($component->set('tags', ['wood'])));
        self::assertSame(['Blue chair'], $this->names($component->set('tags', ['wood', 'garden'])));
        self::assertSame(['Garden', 'Wood'], $component->render()->crawler()->filter('tbody .badge')->each(static fn ($tag) => $tag->text()));
        self::assertSame(['Old chair'], $this->names($component->set('tags', ['garden'])->call('show', ['archived' => 1, 'sort' => 'deleted_at', 'direction' => 'desc'])));
        self::assertSame([], $this->names($component->set('tags', ['unknown'])));
    }

    private function names(TestLiveComponent $component): array
    {
        return $component->render()->crawler()->filter('tbody tr[id] td:first-child')->each(static fn ($cell) => $cell->text());
    }

    public function testSwitchBetweenActiveAndArchive(): void
    {
        $entityManager = $this->resetDatabase();
        $entityManager->persist((new Product())->setName('Active chair'));
        $entityManager->persist((new Product())->setName('Old chair')->setDeletedAt(new \DateTime('-2 days')));
        $entityManager->persist((new Product())->setName('Recent chair')->setDeletedAt(new \DateTime('-1 day')));
        $entityManager->flush();
        $component = $this->createLiveComponent(Index::class)->actingAs($this->createUser($entityManager));

        $component->call('show', ['archived' => 1, 'sort' => 'deleted_at', 'direction' => 'desc']);
        $html = (string) $component->render();
        self::assertMatchesRegularExpression('/Recent chair.*Old chair/s', $html);
        self::assertStringNotContainsString('Active chair', $html);

        $component->call('show', ['archived' => 0, 'sort' => 'name', 'direction' => 'asc']);
        $html = (string) $component->render();
        self::assertStringContainsString('Active chair', $html);
        self::assertStringNotContainsString('Old chair', $html);
    }
}
