<?php

namespace App\Twig\Components;

use App\Entity\User;
use App\Repository\ProductRepository;
use App\Repository\TaskRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class Dashboard
{
    private const int WEEKS = 8;
    private const int MAX_BOARDS = 8;

    public function __construct(
        private readonly TaskRepository $taskRepository,
        private readonly ProductRepository $productRepository,
        private readonly ChartBuilderInterface $chartBuilder,
        #[Autowire(service: 'security.token_storage')]
        private readonly TokenStorageInterface $tokenStorage,
    ) {
    }

    public function getOpenTasks(): int
    {
        return $this->taskRepository->countOpen($this->getUser());
    }

    public function getOverdueTasks(): int
    {
        return $this->taskRepository->countOpen($this->getUser(), until: new \DateTimeImmutable('today'));
    }

    public function getTasksDueSoon(): int
    {
        return $this->taskRepository->countOpen($this->getUser(), new \DateTimeImmutable('today'), new \DateTimeImmutable('today +7 days'));
    }

    public function getProducts(): int
    {
        return $this->productRepository->count();
    }

    public function getOpenTasksPerBoard(): array
    {
        return $this->taskRepository->countOpenPerBoard($this->getUser(), self::MAX_BOARDS);
    }

    public function getClosedTasksPerWeek(): array
    {
        $monday = new \DateTimeImmutable('monday this week');
        $weeks = [];
        for ($i = self::WEEKS - 1; $i >= 0; --$i) {
            $weeks[$monday->modify("-$i weeks")->format('Y-m-d')] = 0;
        }
        foreach ($this->taskRepository->findClosedDates($this->getUser(), new \DateTimeImmutable(array_key_first($weeks))) as $date) {
            $week = \DateTimeImmutable::createFromInterface($date)->modify('monday this week')->format('Y-m-d');
            if (isset($weeks[$week])) {
                ++$weeks[$week];
            }
        }

        return array_map(
            static fn (string $week, int $total): array => ['name' => new \DateTimeImmutable($week)->format('j M'), 'total' => $total],
            array_keys($weeks),
            $weeks,
        );
    }

    public function createChart(array $rows, string $label, bool $horizontal = false): Chart
    {
        $values = ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'border' => ['display' => false]];
        $names = ['grid' => ['display' => false]];

        return $this->chartBuilder->createChart(Chart::TYPE_BAR)
            ->setData([
                'labels' => array_map(static fn (array $row): string => mb_strimwidth($row['name'], 0, 20, '…'), $rows),
                'datasets' => [['label' => $label, 'data' => array_column($rows, 'total'), 'maxBarThickness' => 24, 'borderRadius' => 4]],
            ])
            ->setOptions([
                'indexAxis' => $horizontal ? 'y' : 'x',
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['display' => false]],
                'scales' => $horizontal ? ['x' => $values, 'y' => $names] : ['x' => $names, 'y' => $values],
            ]);
    }

    private function getUser(): User
    {
        $user = $this->tokenStorage->getToken()?->getUser();

        return $user instanceof User ? $user : throw new \LogicException('The dashboard needs a logged in user.');
    }
}
