<?php

namespace App\Twig\Components\Product;

use App\Query\ProductQuery;
use App\Repository\ProductRepository;
use App\Repository\TagRepository;
use App\Security\Voter\ProductVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PreReRender;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\Pagination\Pagination;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsLiveComponent]
#[IsGranted(ProductVoter::MANAGE)]
final class Index extends AbstractController
{
    use DefaultActionTrait;

    #[LiveProp(url: true)]
    public bool $archived = false;

    #[LiveProp(writable: true, url: true, onUpdated: 'showFirstPage')]
    public string $search = '';

    #[LiveProp(url: true)]
    public string $sort = 'name';

    #[LiveProp(url: true)]
    public string $direction = 'asc';

    #[LiveProp(writable: true, url: true, onUpdated: 'showFirstPage')]
    public array $tags = [];

    #[LiveProp(url: true)]
    public int $page = 1;

    private Pagination $pagination;

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly TagRepository $tagRepository,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[LiveAction]
    public function show(#[LiveArg] bool $archived, #[LiveArg] string $sort, #[LiveArg] string $direction): void
    {
        $this->archived = $archived;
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
    public function delete(#[LiveArg] Uuid $id, EntityManagerInterface $entityManager): void
    {
        if (null === $product = $this->productRepository->find($id)) {
            return;
        }

        $this->denyAccessUnlessGranted(ProductVoter::DELETE, $product);
        $product->setDeletedAt(new \DateTime());
        $entityManager->flush();
    }

    #[LiveAction]
    public function restore(#[LiveArg] Uuid $id, EntityManagerInterface $entityManager): void
    {
        if (null === $product = $this->productRepository->findDeleted($id)) {
            return;
        }

        $this->denyAccessUnlessGranted(ProductVoter::RESTORE, $product);
        $product->setDeletedAt(null);
        $entityManager->flush();
    }

    #[LiveAction]
    public function purge(#[LiveArg] Uuid $id, EntityManagerInterface $entityManager): void
    {
        if (null === $product = $this->productRepository->findDeleted($id)) {
            return;
        }

        $this->denyAccessUnlessGranted(ProductVoter::PURGE, $product);
        $entityManager->remove($product);
        $entityManager->flush();
    }

    public function getPagination(): Pagination
    {
        return $this->pagination;
    }

    public function getAvailableTags(): array
    {
        return $this->tagRepository->findVisible($this->getUser());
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
        $query = (new ProductQuery($this->requestStack->getCurrentRequest()))
            ->setArchived($this->archived)
            ->setSearch($this->search)
            ->setSort($this->sort)
            ->setDirection($this->direction)
            ->setTags($this->tags)
            ->setPage($this->page);

        $this->pagination = $this->productRepository->paginate($query);
        $this->page = $this->pagination->getCurrentPage();
    }
}
