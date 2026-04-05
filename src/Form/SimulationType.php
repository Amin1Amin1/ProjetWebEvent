<?php

namespace App\Form;

use App\Entity\Evenement;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;

class SimulationType extends AbstractType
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
                'attr' => ['class' => 'form-select'],
            ])
            ->add('jours', IntegerType::class, [
                'label' => 'Horizon (jours)',
                'data' => 30,
                'attr' => ['min' => 1, 'max' => 730, 'class' => 'form-control'],
                'constraints' => [
                    new Range(min: 1, max: 730, notInRangeMessage: 'Indiquez un nombre de jours entre {{ min }} et {{ max }}.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => true,
        ]);
    }
}
