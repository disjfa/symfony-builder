<?php

namespace App\Form;

use App\Entity\Board;
use App\Entity\Swimlane;
use App\Entity\Task;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TaskType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $swimlanes = $options['board']->getSwimlanes();

        $builder
            ->add('title', options: ['empty_data' => '', 'attr' => ['autofocus' => true]])
            ->add('description')
            ->add('swimlane', EntityType::class, [
                'class' => Swimlane::class,
                'choices' => $swimlanes,
                'choice_label' => 'name',
                'empty_data' => (string) $swimlanes->first()->getId(),
            ])
            ->add('startDate', DateType::class, ['required' => false])
            ->add('dueDate', DateType::class, ['required' => false])
            ->add('estimate', NumberType::class, [
                'label' => 'Estimate (hours)',
                'required' => false,
                'html5' => true,
                'attr' => ['min' => 0, 'step' => 0.25],
            ])
            ->add('tags', TagsType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults(['data_class' => Task::class])
            ->setRequired('board')
            ->setAllowedTypes('board', Board::class);
    }
}
