<?php

namespace App\Form;

use App\Entity\Evenement;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotNull;

class MarketingPitchType extends AbstractType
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
                    ->orderBy('e.titre', 'ASC'),
            ])
            ->add('ton', ChoiceType::class, [
                'label' => 'Ton',
                'choices' => [
                    'Professionnel' => 'professionnel',
                    'Dynamique & direct' => 'dynamique et direct',
                ],
                'data' => 'professionnel',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('canal', ChoiceType::class, [
                'label' => 'Canal cible',
                'choices' => [
                    'Réseaux sociaux' => 'réseaux sociaux',
                    'Newsletter / e-mail' => 'email',
                    'Site vitrine' => 'site web',
                ],
                'data' => 'réseaux sociaux',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('consigne', TextareaType::class, [
                'label' => 'Consignes supplémentaires (optionnel)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 3,
                    'placeholder' => 'Ex. : insister sur le côté familial, public jeune, soirée VIP…',
                ],
                'constraints' => [new Length(max: 1200)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
