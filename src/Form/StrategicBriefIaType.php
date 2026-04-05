<?php

namespace App\Form;

use App\Entity\Evenement;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotNull;

class StrategicBriefIaType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('evenement', EntityType::class, [
                'class' => Evenement::class,
                'choice_label' => 'titre',
                'label' => 'Événement',
                'placeholder' => 'Choisir une fiche',
                'required' => true,
                'constraints' => [new NotNull(message: 'Sélectionnez un événement.')],
                'attr' => ['class' => 'form-select'],
                'query_builder' => static fn ($repository) => $repository->createQueryBuilder('e')
                    ->orderBy('e.dateEvenement', 'ASC')
                    ->addOrderBy('e.titre', 'ASC'),
            ])
            ->add('focus', TextareaType::class, [
                'label' => 'Priorité ou contexte (optionnel)',
                'required' => false,
                'help' => 'Ex. : lancer les dernières places, cible entreprises, éviter les promos agressives…',
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 3,
                    'placeholder' => 'Oriente le brief sans modifier les données catalogue…',
                ],
                'constraints' => [new Length(max: 1500)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
