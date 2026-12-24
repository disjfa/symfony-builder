<?php

namespace App\Tests\Twig\Components\Product;

use App\Entity\Product;
use App\Entity\Tag;
use App\Entity\User;
use App\Tests\ResetDatabaseTrait;
use App\Twig\Components\Product\Form;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class FormTest extends KernelTestCase
{
    use InteractsWithLiveComponents;
    use ResetDatabaseTrait;

    private EntityManagerInterface $entityManager;
    private User $user;

    protected function setUp(): void
    {
        $this->entityManager = $this->resetDatabase();
        $this->user = $this->createUser($this->entityManager);
    }

    public function testCreate(): void
    {
        $this->createLiveComponent(Form::class)->actingAs($this->user)
            ->submitForm(['product' => ['name' => 'Blue chair', 'content' => 'Wood']], 'save');

        $products = $this->entityManager->getRepository(Product::class)->findAll();
        self::assertCount(1, $products);
        self::assertSame('Blue chair', $products[0]->getName());
    }

    public function testUpdate(): void
    {
        $product = (new Product())->setName('Blue chair');
        $this->entityManager->persist($product);
        $this->entityManager->flush();

        $this->createLiveComponent(Form::class, ['product' => $product])->actingAs($this->user)
            ->submitForm(['product' => ['name' => 'Red chair']], 'save');

        $this->entityManager->clear();
        $products = $this->entityManager->getRepository(Product::class)->findAll();
        self::assertCount(1, $products);
        self::assertSame('Red chair', $products[0]->getName());
    }

    public function testSaveNeedsAUser(): void
    {
        try {
            $this->createLiveComponent(Form::class)
                ->submitForm(['product' => ['name' => 'Blue chair']], 'save');
        } catch (AccessDeniedException) {
        }

        self::assertCount(0, $this->entityManager->getRepository(Product::class)->findAll());
    }

    public function testSaveDoesNotRecreateAProductThatWasArchivedMeanwhile(): void
    {
        $product = (new Product())->setName('Blue chair');
        $this->entityManager->persist($product);
        $this->entityManager->flush();
        $component = $this->createLiveComponent(Form::class, ['product' => $product])->actingAs($this->user);
        $component->render();
        $this->entityManager->getConnection()->executeStatement("UPDATE product SET deleted_at = '2026-01-01 00:00:00'");
        $this->entityManager->clear();

        try {
            $component->submitForm(['product' => ['name' => 'Red chair']], 'save');
        } catch (NotFoundHttpException) {
        }

        self::assertSame(['Blue chair'], $this->entityManager->getConnection()->fetchFirstColumn('SELECT name FROM product'));
    }

    public function testNameIsRequired(): void
    {
        $component = $this->createLiveComponent(Form::class)->actingAs($this->user);

        try {
            $component->submitForm(['product' => ['name' => '']], 'save');
            self::fail('The form accepted an empty name.');
        } catch (UnprocessableEntityHttpException) {
        }

        self::assertCount(0, $this->entityManager->getRepository(Product::class)->findAll());
    }

    public function testCreateConnectsExistingAndNewTags(): void
    {
        $this->entityManager->persist(new Tag('Garden', 'garden'));
        $this->entityManager->flush();

        $this->createLiveComponent(Form::class)->actingAs($this->user)
            ->submitForm(['product' => ['name' => 'Blue chair', 'tags' => 'garden, Red Wood,red wood,2024']], 'save');

        $this->entityManager->clear();
        $product = $this->entityManager->getRepository(Product::class)->findOneBy([]);
        self::assertSame(['2024' => '2024', 'garden' => 'Garden', 'red-wood' => 'Red Wood'], $this->getTagNames($product));
        self::assertSame(3, $this->entityManager->getRepository(Tag::class)->count());
    }

    public function testUpdateDisconnectsATagAndKeepsIt(): void
    {
        $product = (new Product())->setName('Blue chair')
            ->addTag(new Tag('Garden', 'garden'))
            ->addTag(new Tag('Wood', 'wood'));
        $this->entityManager->persist($product);
        $this->entityManager->flush();

        $component = $this->createLiveComponent(Form::class, ['product' => $product])->actingAs($this->user);
        self::assertSame('Garden,Wood', $component->render()->crawler()->filter('[name="product[tags]"]')->attr('value'));
        $component->submitForm(['product' => ['name' => 'Blue chair', 'tags' => 'Wood']], 'save');

        $this->entityManager->clear();
        $product = $this->entityManager->getRepository(Product::class)->findOneBy([]);
        self::assertSame(['wood' => 'Wood'], $this->getTagNames($product));
        self::assertSame(2, $this->entityManager->getRepository(Tag::class)->count());
    }

    private function getTagNames(Product $product): array
    {
        $names = [];
        foreach ($product->getTags() as $tag) {
            $names[$tag->getSlug()] = $tag->getName();
        }

        return $names;
    }
}
