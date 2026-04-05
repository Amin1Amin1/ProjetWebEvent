<?php

namespace App\Form;

use App\Entity\Evenement;
use App\Entity\Promotion;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

class PromotionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('evenement', EntityType::class, [
                'class' => Evenement::class,
                'choice_label' => 'titre',
                'placeholder' => 'Selectionner un evenement',
                'disabled' => $options['event_locked'],
                'constraints' => $options['event_locked'] ? [] : [new NotNull(message: 'Sélectionnez un événement.')],
            ])
            ->add('reductionPourcentage', IntegerType::class, [
                'label' => 'Reduction (%)',
                'attr' => [
                    'min' => 0,
                    'max' => 100,
                ],
            ])
            ->add('dateDebut', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date de debut',
            ])
            ->add('dateFin', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date de fin',
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Enregistrer',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Promotion::class,
            'event_locked' => false,
        ]);

        $resolver->setAllowedTypes('event_locked', 'bool');
    }
}
