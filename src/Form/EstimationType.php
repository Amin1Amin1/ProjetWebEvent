<?php

namespace App\Form;

use App\Entity\Evenement;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;

class EstimationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('evenement', EntityType::class, [
                'class' => Evenement::class,
                'choice_label' => 'titre',
                'label' => 'Événement',
                'placeholder' => 'Choisir un événement',
                'required' => true,
                'constraints' => [new NotNull(message: 'Sélectionnez un événement.')],
                'attr' => ['class' => 'form-select', 'data-estimation-event' => '1'],
                'query_builder' => static fn ($repository) => $repository->createQueryBuilder('e')
                    ->orderBy('e.titre', 'ASC'),
            ])
            ->add('dateSessionChoisie', ChoiceType::class, [
                'label' => 'Date de session',
                'placeholder' => 'Choisir une date',
                'choices' => $options['session_choices'],
                'required' => true,
                'constraints' => [new NotBlank(message: 'Choisissez une date de session.')],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('quantite', IntegerType::class, [
                'label' => 'Nombre de billets',
                'attr' => ['class' => 'form-control', 'min' => 1, 'max' => 9999],
                'constraints' => [
                    new Range(min: 1, max: 9999, notInRangeMessage: 'Le nombre de billets doit être entre {{ min }} et {{ max }}.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'session_choices' => [],
        ]);

        $resolver->setAllowedTypes('session_choices', 'array');
    }
}
