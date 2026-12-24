<?php

namespace App\Form;

use App\Autocomplete\TagAutocompleter;
use App\Form\DataTransformer\TagsTransformer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class TagsType extends AbstractType
{
    public function __construct(
        private readonly TagsTransformer $transformer,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer($this->transformer);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'required' => false,
            'autocomplete' => true,
            'autocomplete_url' => $this->urlGenerator->generate('ux_autocomplete', ['alias' => TagAutocompleter::ALIAS]),
            'min_characters' => 1,
            'tom_select_options' => [
                'create' => true,
                'createOnBlur' => true,
                'delimiter' => TagsTransformer::SEPARATOR,
            ],
        ]);
    }

    public function getParent(): string
    {
        return TextType::class;
    }
}
