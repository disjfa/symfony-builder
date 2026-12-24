<?php

namespace App\Twig\Components\Task;

use App\Entity\Board;
use App\Entity\Swimlane;
use App\Entity\Task;
use App\Query\TaskQuery;
use App\Repository\TagRepository;
use App\Repository\TaskRepository;
use App\Security\Voter\BoardVoter;
use App\Security\Voter\TaskVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\Attribute\PreReRender;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\Pagination\Pagination;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsLiveComponent]
#[IsGranted(BoardVoter::MANAGE)]
final class Index extends AbstractController
{
    use ComponentToolsTrait;
    use DefaultActionTrait;

    private const int MAX_TITLE_LENGTH = 255;

    #[LiveProp]
    public ?Board $board = null;

    #[LiveProp(url: true)]
    public string $view = 'kanban';

    #[LiveProp(writable: true, url: true, onUpdated: 'showFirstPage')]
    public string $search = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'showFirstPage')]
    public array $tags = [];

    #[LiveProp(url: true)]
    public string $sort = 'swimlane';

    #[LiveProp(url: true)]
    public string $direction = 'asc';

    #[LiveProp(url: true)]
    public int $page = 1;

    #[LiveProp(url: true)]
    public string $month = '';

    #[LiveProp(writable: true)]
    public string $newTask = '';

    #[LiveProp]
    public int $formNumber = 0;

    #[LiveProp]
    public ?Task $formTask = null;

    #[LiveProp]
    public ?Swimlane $formSwimlane = null;

    #[LiveProp]
    public ?\DateTime $formDate = null;

    private ?Pagination $pagination = null;
    private array $kanban = [];
    private string $calendarUrl = '';

    public function __construct(
        private readonly TaskRepository $taskRepository,
        private readonly TagRepository $tagRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[PostHydrate]
    public function checkAccess(): void
    {
        $this->denyAccessUnlessGranted(BoardVoter::VIEW, $this->board ?? throw $this->createNotFoundException());
    }

    #[LiveAction]
    public function show(#[LiveArg] string $view, #[LiveArg] string $sort, #[LiveArg] string $direction): void
    {
        $this->view = $view;
        $this->sort = $sort;
        $this->direction = $direction;
        $this->showFirstPage();
    }

    #[LiveAction]
    public function goToPage(#[LiveArg] int $page): void
    {
        $this->page = $page;
    }

    #[LiveAction]
    public function showMonth(#[LiveArg] string $month): void
    {
        $this->month = $month;
    }

    #[LiveAction]
    public function reschedule(#[LiveArg] Uuid $id, #[LiveArg] string $start, #[LiveArg] string $end): void
    {
        $task = $this->findTask($id);
        $start = $this->parseDate($start);
        $end = $this->parseDate($end);
        if (null === $task || null === $start || null === $end || $end < $start) {
            return;
        }

        $this->denyAccessUnlessGranted(TaskVoter::EDIT, $task);
        $this->taskRepository->save($task->reschedule($start, $end));
    }

    #[LiveAction]
    public function add(): void
    {
        $title = mb_substr(trim($this->newTask), 0, self::MAX_TITLE_LENGTH);
        $this->newTask = '';
        if ('' === $title) {
            return;
        }

        $swimlane = $this->getFirstSwimlane();
        $this->taskRepository->move((new Task($swimlane))->setTitle($title), $swimlane);
    }

    #[LiveAction]
    public function openForm(#[LiveArg] ?Uuid $task = null, #[LiveArg] ?Uuid $swimlane = null, #[LiveArg] string $date = ''): void
    {
        $this->formTask = null === $task ? null : $this->findTask($task) ?? throw $this->createNotFoundException();
        $this->formSwimlane = null === $swimlane ? null : $this->board->findSwimlane($swimlane);
        $this->formDate = $this->parseDate($date);
        ++$this->formNumber;
        $this->dispatchBrowserEvent('task-form:show');
    }

    #[LiveListener('taskSaved')]
    public function closeForm(): void
    {
        $this->dispatchBrowserEvent('task-form:hide');
    }

    #[LiveAction]
    public function move(#[LiveArg] Uuid $id, #[LiveArg] Uuid $list, #[LiveArg] ?Uuid $before = null): void
    {
        $task = $this->findTask($id);
        $swimlane = $this->board->findSwimlane($list);
        if (null === $task || null === $swimlane) {
            return;
        }

        $this->denyAccessUnlessGranted(TaskVoter::EDIT, $task);
        $this->taskRepository->move($task, $swimlane, null === $before ? null : $this->findTask($before));
    }

    #[LiveAction]
    public function toggle(#[LiveArg] Uuid $id): void
    {
        $task = $this->findTask($id);
        $swimlane = null === $task ? null : $this->board->findFirstSwimlane(!$task->isClosed());
        if (null === $swimlane) {
            return;
        }

        $this->denyAccessUnlessGranted(TaskVoter::EDIT, $task);
        $this->taskRepository->move($task, $swimlane);
    }

    #[LiveAction]
    public function delete(#[LiveArg] Uuid $id): void
    {
        if (null === $task = $this->findTask($id)) {
            return;
        }

        $this->denyAccessUnlessGranted(TaskVoter::DELETE, $task);
        $task->setDeletedAt(new \DateTime());
        $this->entityManager->flush();
    }

    #[LiveAction]
    public function restore(#[LiveArg] Uuid $id): void
    {
        if (null === $task = $this->findDeletedTask($id)) {
            return;
        }

        $this->denyAccessUnlessGranted(TaskVoter::RESTORE, $task);
        $task->setDeletedAt(null);
        $this->entityManager->flush();
    }

    #[LiveAction]
    public function purge(#[LiveArg] Uuid $id): void
    {
        if (null === $task = $this->findDeletedTask($id)) {
            return;
        }

        $this->denyAccessUnlessGranted(TaskVoter::PURGE, $task);
        $this->entityManager->remove($task);
        $this->entityManager->flush();
    }

    public function getPagination(): ?Pagination
    {
        return $this->pagination;
    }

    public function getKanban(): array
    {
        return $this->kanban;
    }

    public function getCalendarUrl(): string
    {
        return $this->calendarUrl;
    }

    public function getFirstSwimlane(): Swimlane
    {
        return $this->board->findFirstSwimlane(false) ?? $this->board->getSwimlanes()->first();
    }

    public function getAvailableTags(): array
    {
        return $this->tagRepository->findForTasks($this->board);
    }

    public function getPageLinkAttributes(): \Closure
    {
        return static fn (array $link): array => [
            'data-action' => 'live#action:prevent',
            'data-live-action-param' => 'goToPage',
            'data-live-page-param' => $link['page'],
        ];
    }

    public function showFirstPage(): void
    {
        $this->page = 1;
    }

    #[PostMount]
    #[PreReRender]
    public function load(): void
    {
        $query = (new TaskQuery($this->board, $this->requestStack->getCurrentRequest()))
            ->setView($this->view)
            ->setSearch($this->search)
            ->setTags($this->tags)
            ->setSort($this->sort)
            ->setDirection($this->direction)
            ->setPage($this->page)
            ->setMonth($this->month);
        $this->view = $query->getView();

        if ('kanban' === $this->view) {
            $this->kanban = $this->taskRepository->findForKanban($query);

            return;
        }

        if ('calendar' === $this->view) {
            $this->month = $query->getMonth()->format('Y-m');
            $this->calendarUrl = $this->generateUrl('app_board_calendar', ['board' => $this->board->getId(), 'search' => $query->getSearch(), 'tags' => $query->getTags()]);

            return;
        }

        $this->pagination = $this->taskRepository->paginate($query);
        $this->page = $this->pagination->getCurrentPage();
    }

    private function parseDate(string $date): ?\DateTime
    {
        return \DateTime::createFromFormat('!Y-m-d', $date) ?: null;
    }

    private function findTask(Uuid $id): ?Task
    {
        return $this->onThisBoard($this->taskRepository->find($id));
    }

    private function findDeletedTask(Uuid $id): ?Task
    {
        return $this->onThisBoard($this->taskRepository->findDeleted($id));
    }

    private function onThisBoard(?Task $task): ?Task
    {
        return $task?->getBoard() === $this->board ? $task : null;
    }
}
