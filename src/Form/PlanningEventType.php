<?php

namespace App\Form;

use App\Entity\Evenement;
use App\Entity\PlanningEvent;
use App\Enum\PlanningStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PlanningEventType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('evenement', EntityType::class, [
                'class' => Evenement::class,
                'choice_label' => 'titre',
                'label' => 'Evenement',
                'placeholder' => 'Selectionner un evenement',
                'disabled' => $options['event_locked'],
            ])
            ->add('dateSession', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date de la session',
            ])
            ->add('heureDebut', TimeType::class, [
                'widget' => 'single_text',
                'label' => 'Heure de debut',
            ])
            ->add('heureFin', TimeType::class, [
                'widget' => 'single_text',
                'label' => 'Heure de fin',
            ])
            ->add('placesRestantes', IntegerType::class, [
                'label' => 'Places restantes',
                'attr' => ['min' => 0, 'max' => 100000],
            ])
            ->add('etat', ChoiceType::class, [
                'label' => 'Etat',
                'choices' => PlanningStatus::formStringChoices(),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PlanningEvent::class,
            'event_locked' => false,
        ]);

        $resolver->setAllowedTypes('event_locked', 'bool');
    }
}
