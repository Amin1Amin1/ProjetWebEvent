<?php

namespace App\Form;

use App\Entity\BudgetDepense;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;

class BudgetDepenseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('categorie', TextType::class, [
                'constraints' => [
                    new Length(min: 2, max: 120, minMessage: 'La catégorie doit faire au moins {{ limit }} caractères.'),
                ],
            ])
            ->add('montant', MoneyType::class, ['currency' => 'EUR'])
            ->add('commentaire', TextareaType::class, [
                'required' => false,
                'constraints' => [new Length(max: 5000)],
            ])
            ->add('dateDepense', DateType::class, ['widget' => 'single_text']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BudgetDepense::class,
        ]);
    }
}
