<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class ConciergeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $catChoices = ['Toutes les catégories' => ''];
        foreach ($options['category_choices'] as $c) {
            $catChoices[$c] = $c;
        }

        $builder
            ->add('preferences', TextareaType::class, [
                'label' => 'Vos envies',
                'help' => 'Ex. : musique en plein air, budget serré, sortie en famille…',
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 4,
                    'placeholder' => 'Décrivez le type d’expérience recherchée…',
                ],
                'constraints' => [
                    new NotBlank(message: 'Décrivez au moins brièvement vos envies.'),
                    new Length(max: 2000),
                ],
            ])
            ->add('maxBudget', NumberType::class, [
                'label' => 'Budget max. par place (€)',
                'required' => false,
                'html5' => true,
                'attr' => ['class' => 'form-control', 'step' => '0.01', 'min' => '0', 'max' => '999999'],
                'constraints' => [
                    new PositiveOrZero(message: 'Le budget doit être positif ou vide.'),
                    new LessThanOrEqual(value: '999999.99', message: 'Le budget ne peut pas dépasser {{ compared_value }}.'),
                ],
            ])
            ->add('categorie', ChoiceType::class, [
                'label' => 'Filtrer par catégorie',
                'choices' => $catChoices,
                'required' => false,
                'placeholder' => false,
                'attr' => ['class' => 'form-select'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'category_choices' => [],
        ]);

        $resolver->setAllowedTypes('category_choices', 'array');
    }
}
