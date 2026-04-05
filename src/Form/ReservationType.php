<?php

namespace App\Form;

use App\Entity\ReservationEvent;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateSessionChoisie', ChoiceType::class, [
                'label' => 'Date de reservation',
                'placeholder' => 'Choisir une date',
                'choices' => $options['session_choices'],
                'constraints' => [
                    new NotBlank(message: 'Choisis une date de session.'),
                ],
            ])
            ->add('quantite', IntegerType::class, [
                'label' => 'Quantite',
                'attr' => ['min' => 1, 'max' => 9999],
                'constraints' => [
                    new Range(min: 1, max: 9999, notInRangeMessage: 'La quantite doit etre comprise entre {{ min }} et {{ max }}.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReservationEvent::class,
            'session_choices' => [],
        ]);

        $resolver->setAllowedTypes('session_choices', 'array');
    }
}
