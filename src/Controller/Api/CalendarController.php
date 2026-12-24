<?php

namespace App\Controller\Api;

use App\Calendar\CalendarEvent;
use App\Entity\Board;
use App\Entity\User;
use App\Event\CalendarLoadEvent;
use App\Query\CalendarQuery;
use App\Security\Voter\BoardVoter;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

#[Route('/api')]
#[IsGranted('IS_AUTHENTICATED')]
#[OA\Tag('Calendar')]
#[OA\Response(
    response: Response::HTTP_OK,
    description: 'The events between two dates',
    content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: CalendarEvent::class, groups: [CalendarEvent::GROUP]))),
)]
#[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'The dates are invalid')]
final class CalendarController extends AbstractController
{
    public function __construct(private readonly EventDispatcherInterface $eventDispatcher)
    {
    }

    #[Route('/calendar', name: 'app_calendar', methods: ['GET'])]
    #[OA\Get(summary: 'Everything on the calendar of the current user')]
    public function user(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] CalendarQuery $query,
        #[CurrentUser] User $user,
    ): JsonResponse {
        return $this->load(new CalendarLoadEvent($query, $user));
    }

    #[Route('/board/{board}/calendar', name: 'app_board_calendar', methods: ['GET'])]
    #[IsGranted(BoardVoter::VIEW, 'board', statusCode: Response::HTTP_NOT_FOUND)]
    #[OA\Get(summary: 'The calendar of one task board')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'The board does not exist, or the user is not a member')]
    public function board(
        Board $board,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] CalendarQuery $query,
        #[CurrentUser] User $user,
    ): JsonResponse {
        return $this->load(new CalendarLoadEvent($query, $user, $board));
    }

    private function load(CalendarLoadEvent $event): JsonResponse
    {
        return $this->json($this->eventDispatcher->dispatch($event)->getCalendarEvents(), context: ['groups' => [CalendarEvent::GROUP], 'skip_null_values' => true]);
    }
}
