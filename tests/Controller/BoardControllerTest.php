<?php

namespace App\Tests\Controller;

use App\Entity\Board;
use App\Entity\Tag;
use App\Entity\Task;
use App\Entity\User;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BoardControllerTest extends WebTestCase
{
    use ResetDatabaseTrait;

    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private User $owner;
    private User $member;
    private User $stranger;
    private Board $board;
    private Task $task;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = $this->resetDatabase();
        $this->owner = $this->createUser($this->entityManager);
        $this->member = new User('robin@example.com');
        $this->stranger = new User('alex@example.com');
        $this->board = (new Board($this->owner))->setName('House')->addMember($this->member);
        $this->task = (new Task($this->board->getSwimlanes()->first()))->setTitle('Paint the wall')->addTag(new Tag('Secret', 'secret'));
        foreach ([$this->member, $this->stranger, $this->board, $this->task] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();
    }

    public function testOnlyConnectedPeopleSeeABoard(): void
    {
        $pages = ['', '/task/new', '/task/'.$this->task->getId(), '/task/'.$this->task->getId().'/edit'];
        $this->client->request('GET', $this->url());
        self::assertResponseRedirects('/login');

        foreach ([[$this->owner, 200], [$this->member, 200], [$this->stranger, 404]] as [$user, $status]) {
            $this->client->loginUser($user);
            foreach ($pages as $page) {
                $this->client->request('GET', $this->url().$page);
                self::assertResponseStatusCodeSame($status, $user->getEmail().$page);
            }
            $this->client->request('GET', '/board');
            self::assertSelectorCount(404 === $status ? 0 : 1, 'tbody a[href="'.$this->url().'"].menu-item');
        }
    }

    public function testOnlyTheOwnerOpensTheSettings(): void
    {
        foreach ([[$this->owner, 200], [$this->member, 404], [$this->stranger, 404]] as [$user, $status]) {
            $this->client->loginUser($user);
            $this->client->request('GET', $this->url().'/edit');
            self::assertResponseStatusCodeSame($status, $user->getEmail());
        }

        $this->client->loginUser($this->member);
        $this->client->request('GET', $this->url());
        self::assertSelectorNotExists('a[href$="/edit"]:contains("Settings")');
        $this->client->request('POST', $this->url());
        self::assertResponseStatusCodeSame(404);
    }

    public function testNewBoardPage(): void
    {
        $this->client->loginUser($this->stranger);
        $this->client->request('GET', '/board/new');

        self::assertResponseIsSuccessful();
        self::assertInputValueSame('board[name]', '');
    }

    public function testATaskOpensOnlyOnItsOwnBoard(): void
    {
        $other = (new Board($this->stranger))->setName('Other');
        $this->entityManager->persist($other);
        $this->entityManager->flush();

        $this->client->loginUser($this->stranger);
        $this->client->request('GET', '/board/'.$other->getId().'/task/'.$this->task->getId());

        self::assertResponseStatusCodeSame(404);
    }

    public function testNobodyOpensAnArchivedBoard(): void
    {
        $this->board->setDeletedAt(new \DateTime());
        $this->entityManager->flush();
        $this->client->loginUser($this->owner);

        foreach (['', '/edit', '/task/'.$this->task->getId()] as $page) {
            $this->client->request('GET', $this->url().$page);
            self::assertResponseStatusCodeSame(404, $page);
        }
    }

    public function testTheOwnerDeletesTheBoardAndAMemberDeletesATask(): void
    {
        $this->client->loginUser($this->member);
        $this->client->request('GET', $this->url().'/task/'.$this->task->getId());
        $this->client->submitForm('Delete task');
        self::assertResponseRedirects($this->url(), 303);

        $this->client->loginUser($this->owner);
        $this->client->request('GET', $this->url().'/edit');
        $this->client->submitForm('Delete board');
        self::assertResponseRedirects('/board', 303);

        $connection = $this->entityManager->getConnection();
        self::assertIsString($connection->fetchOne('SELECT deleted_at FROM task'));
        self::assertIsString($connection->fetchOne('SELECT deleted_at FROM board'));
    }

    public function testTagsOfABoardAreOnlySuggestedToConnectedPeople(): void
    {
        foreach ([[$this->member, 1], [$this->stranger, 0]] as [$user, $count]) {
            $this->client->loginUser($user);
            $this->client->request('GET', '/autocomplete/tag?query=sec');
            self::assertCount($count, json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['results'], $user->getEmail());
        }
    }

    public function testPagesAcceptAnyUrl(): void
    {
        $this->client->loginUser($this->owner);

        foreach (['?view=x', '?view[]=x', '?view=all&sort[]=x', '?view=list&page=abc', '?view=list&page=99&sort=id;drop', '?view=archive&tags[a][b]=c', '/task/new?swimlane=x', '/task/new?swimlane[]=x'] as $query) {
            $this->client->request('GET', $this->url().$query);
            self::assertLessThan(500, $this->client->getResponse()->getStatusCode(), $query);
        }
    }

    private function url(): string
    {
        return '/board/'.$this->board->getId();
    }
}
