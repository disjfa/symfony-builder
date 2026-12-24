<?php

namespace App\Tests\Form;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\ButtonType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\RangeType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Twig\Environment;

final class BootstrapThemeTest extends KernelTestCase
{
    private const array CHOICES = ['choices' => ['Red' => 'red', 'Blue' => 'blue']];

    public function testSelect(): void
    {
        $crawler = $this->renderField(ChoiceType::class, self::CHOICES);

        self::assertCount(1, $crawler->filter('.mb-5 > label.form-label + select.form-control'));
    }

    public function testCheckbox(): void
    {
        $crawler = $this->renderField(CheckboxType::class);

        self::assertCount(1, $crawler->filter('.form-field > input.check[type=checkbox]'));
        self::assertCount(1, $crawler->filter('.form-field > input + label[for=form_field]'));
        self::assertCount(1, $crawler->filter('label'));
    }

    public function testSwitch(): void
    {
        $crawler = $this->renderField(CheckboxType::class, ['label_attr' => ['class' => 'checkbox-switch']]);

        self::assertCount(1, $crawler->filter('.form-field > .switch > input[role=switch]:not(.check)'));
        self::assertCount(1, $crawler->filter('.form-field > .switch + label'));
    }

    public function testRadios(): void
    {
        $crawler = $this->renderField(ChoiceType::class, self::CHOICES + ['expanded' => true]);

        self::assertCount(2, $crawler->filter('.form-field > input.radio[type=radio] + label'));
    }

    public function testInlineRadios(): void
    {
        $crawler = $this->renderField(ChoiceType::class, self::CHOICES + ['expanded' => true, 'label_attr' => ['class' => 'radio-inline']]);

        self::assertCount(2, $crawler->filter('.form-field.d-inline-grid > input.radio'));
    }

    public function testToggleButtons(): void
    {
        $crawler = $this->renderField(ChoiceType::class, self::CHOICES + [
            'expanded' => true,
            'label' => false,
            'label_attr' => ['class' => 'btn-outline theme-primary'],
            'choice_attr' => static fn (): array => ['class' => 'btn-check'],
        ]);

        self::assertCount(2, $crawler->filter('label.btn-check.btn-outline.theme-primary > input[type=radio]:not(.btn-check)'));
        self::assertSame('Red', trim($crawler->filter('label')->first()->text()));
    }

    public function testRange(): void
    {
        $crawler = $this->renderField(RangeType::class);

        self::assertCount(1, $crawler->filter('div.form-range > input.form-range-input:not(.form-range)[type=range]'));
    }

    public function testFloatingLabelComesBeforeTheField(): void
    {
        $crawler = $this->renderField(TextType::class, ['row_attr' => ['class' => 'form-floating']]);

        self::assertCount(1, $crawler->filter('.form-floating > label + input.form-control'));
    }

    public function testButtons(): void
    {
        self::assertSame('btn-subtle theme-primary', $this->renderField(SubmitType::class)->filter('button[type=submit]')->attr('class'));
        self::assertSame('btn-subtle theme-secondary', $this->renderField(ButtonType::class)->filter('button[type=button]')->attr('class'));
        self::assertSame('btn-outline', $this->renderField(SubmitType::class, ['attr' => ['class' => 'btn-outline']])->filter('button')->attr('class'));
    }

    public function testErrors(): void
    {
        $form = $this->createForm(CheckboxType::class);
        $form->submit([]);
        $form->addError(new FormError('Form error'));
        $form->get('field')->addError(new FormError('Field error'));
        $crawler = $this->render($form);

        self::assertSame('Form error', $crawler->filter('.alert.theme-danger')->text());
        self::assertSame('Field error', $crawler->filter('.invalid-feedback')->text());
        self::assertCount(1, $crawler->filter('input.check.is-invalid'));
    }

    private function renderField(string $type, array $options = []): Crawler
    {
        return $this->render($this->createForm($type, $options));
    }

    private function createForm(string $type, array $options = []): FormInterface
    {
        return self::getContainer()->get(FormFactoryInterface::class)
            ->createBuilder(options: ['csrf_protection' => false])
            ->add('field', $type, $options)
            ->getForm();
    }

    private function render(FormInterface $form): Crawler
    {
        $html = self::getContainer()->get(Environment::class)
            ->createTemplate('{{ form(form) }}')
            ->render(['form' => $form->createView()]);

        self::assertDoesNotMatchRegularExpression('/form-check|btn-primary|btn-secondary|alert-danger/', $html);

        return new Crawler($html);
    }
}
