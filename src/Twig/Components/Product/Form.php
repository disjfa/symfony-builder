<?php

namespace App\Twig\Components\Product;

use App\Entity\Product;
use App\Form\ProductType;
use App\Security\Voter\ProductVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
#[IsGranted(ProductVoter::MANAGE)]
final class Form extends AbstractController
{
    use ComponentWithFormTrait;
    use DefaultActionTrait;

    #[LiveProp(fieldName: 'entity')]
    public ?Product $product = null;

    #[LiveProp]
    public bool $isNew = true;

    public function mount(?Product $product = null): void
    {
        $this->product = $product;
        $this->isNew = null === $product;
    }

    #[LiveAction]
    public function save(EntityManagerInterface $entityManager): Response
    {
        if (!$this->isNew) {
            $this->denyAccessUnlessGranted(ProductVoter::EDIT, $this->product ?? throw $this->createNotFoundException('The product was archived while the form was open.'));
        }

        $this->submitForm();

        $entityManager->persist($this->getForm()->getData());
        $entityManager->flush();

        return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->createForm(ProductType::class, $this->product ?? new Product());
    }
}
