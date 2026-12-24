<?php

namespace App\Tests\Form;

use App\Entity\Product;
use App\Form\ProductType;
use App\Tests\ResetDatabaseTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;

final class TagsTypeTest extends KernelTestCase
{
    use ResetDatabaseTrait;

    #[DataProvider('provideInvalidTags')]
    public function testInvalidTag(string $tags, string $error): void
    {
        $this->resetDatabase();
        $form = self::getContainer()->get(FormFactoryInterface::class)
            ->create(ProductType::class, new Product(), ['csrf_protection' => false]);

        $form->submit(['name' => 'Blue chair', 'tags' => $tags]);

        self::assertFalse($form->isValid());
        self::assertStringContainsString($error, (string) $form->get('tags')->getErrors());
    }

    public static function provideInvalidTags(): iterable
    {
        yield 'no letter or number' => ['Wood,!!!', 'The tag "!!!" must contain a letter or a number.'];
        yield 'too long' => [str_repeat('a', 101), 'This value is too long. It should have 100 characters or less.'];
    }
}
