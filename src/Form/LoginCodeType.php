<?php

namespace App\Form;

use App\Form\Model\LoginCodeRequest;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class LoginCodeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('code', TextType::class, [
            'label' => 'Six-digit code',
            'empty_data' => '',
            'attr' => [
                'autocomplete' => 'one-time-code',
                'inputmode' => 'numeric',
                'maxlength' => 6,
                'pattern' => '[0-9]{6}',
                'placeholder' => '123456',
                'autofocus' => true,
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => LoginCodeRequest::class]);
    }
}
