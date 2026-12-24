<?php

namespace App\Tests\Query;

use App\Query\ProductQuery;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class ProductQueryTest extends TestCase
{
    public function testReadsTheRequest(): void
    {
        $query = new ProductQuery(Request::create('/product?archived=1&search=+oak+&sort=deleted_at&direction=desc&tags[]=wood&page=3'));

        self::assertTrue($query->isArchived());
        self::assertSame(['oak', 'deleted_at', 'desc', ['wood'], 3], [$query->getSearch(), $query->getSort(), $query->getDirection(), $query->getTags(), $query->getPage()]);
    }

    public function testHasDefaults(): void
    {
        foreach ([new ProductQuery(), new ProductQuery(Request::create('/product'))] as $query) {
            self::assertFalse($query->isArchived());
            self::assertSame(['name', 'asc', [], 1, 20], [$query->getSort(), $query->getDirection(), $query->getTags(), $query->getPage(), $query->getPerPage()]);
        }
    }

    public function testIgnoresMalformedParameters(): void
    {
        $query = new ProductQuery(Request::create('/product?archived=maybe&search[]=x&sort[]=name&direction[]=desc&page=abc&tags[a][b]=c'));

        self::assertFalse($query->isArchived());
        self::assertSame(['name', 'asc', [], 1], [$query->getSort(), $query->getDirection(), $query->getTags(), $query->getPage()]);
    }

    public function testReplacesUnknownValues(): void
    {
        $query = new ProductQuery();
        $query->setSort('id; DROP TABLE product');
        $query->setDirection('sideways');
        $query->setTags(['wood', ['x'], 'wood', 'garden']);

        self::assertSame(['name', 'asc', ['wood', 'garden']], [$query->getSort(), $query->getDirection(), $query->getTags()]);
    }

    public function testKeepsNumbersInRange(): void
    {
        $query = new ProductQuery();

        $query->setPage(-5);
        $query->setPerPage(0);
        self::assertSame([1, 1], [$query->getPage(), $query->getPerPage()]);

        $query->setPage(\PHP_INT_MAX);
        $query->setPerPage(5000);
        $query->setTags(array_map(strval(...), range(1, 50)));
        self::assertSame([1000, 100], [$query->getPage(), $query->getPerPage()]);
        self::assertCount(10, $query->getTags());
    }
}
