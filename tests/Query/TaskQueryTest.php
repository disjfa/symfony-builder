<?php

namespace App\Tests\Query;

use App\Entity\Board;
use App\Entity\User;
use App\Query\TaskQuery;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class TaskQueryTest extends TestCase
{
    public function testReadsTheRequest(): void
    {
        $query = new TaskQuery(new Board(new User('jamie@example.com')), Request::create('/board/1?view=archive&search=+paint+&sort=title&tags[]=home&page=2'));

        self::assertSame([true, 'paint', 'title', ['home'], 2], [$query->isArchived(), $query->getSearch(), $query->getSort(), $query->getTags(), $query->getPage()]);
        self::assertSame('archive', $query->toUrlParameters()['view']);
    }

    public function testReadsTheMonth(): void
    {
        $board = new Board(new User('jamie@example.com'));

        self::assertSame('2026-02', (new TaskQuery($board, Request::create('/?view=calendar&month=2026-02')))->toUrlParameters()['month']);
        foreach (['month=2026-13', 'month=tomorrow', 'month[]=2026-02', ''] as $url) {
            self::assertSame(date('Y-m-01 00:00'), (new TaskQuery($board, Request::create('/?'.$url)))->getMonth()->format('Y-m-d H:i'), $url);
        }
    }

    public function testIgnoresMalformedParameters(): void
    {
        $query = new TaskQuery(new Board(new User('jamie@example.com')), Request::create('/board/1?view[]=archive&sort=id;drop&page=abc'));

        self::assertSame(['kanban', false, 'swimlane', 1], [$query->getView(), $query->isArchived(), $query->getSort(), $query->getPage()]);
    }
}
