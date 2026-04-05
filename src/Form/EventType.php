<?php

namespace App\Form;

use App\Entity\Evenement;
use App\Enum\EventCategory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class EventType extends AbstractType
{
    private const CATEGORY_DATALIST_ID = 'event_categories_suggestions';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre')
            ->add('description', TextareaType::class)
            ->add('dateEvenement', DateType::class, ['widget' => 'single_text'])
            ->add('heure', TimeType::class, ['widget' => 'single_text'])
            ->add('prix', MoneyType::class, ['currency' => 'EUR'])
            ->add('categorie', TextType::class, [
                'label' => 'Catégorie',
                'required' => true,
                'trim' => true,
                'attr' => [
                    'class' => 'form-control',
                    'list' => self::CATEGORY_DATALIST_ID,
                    'maxlength' => 50,
                    'autocomplete' => 'off',
                    'placeholder' => 'Tapez ou choisissez une suggestion…',
                ],
                'help' => 'Saisie libre ou sélection parmi les catégories déjà utilisées et les modèles (Festival, Gastronomie, etc.). Une nouvelle catégorie apparaîtra dans les filtres du site après enregistrement.',
            ])
            ->add('budgetPrevisionnel', MoneyType::class, ['currency' => 'EUR', 'required' => false])
            ->add('seuilAlerteBudgetaire', IntegerType::class, [
                'attr' => ['min' => 0, 'max' => 100],
            ])
            ->add('imageFile', FileType::class, [
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '5M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                        mimeTypesMessage: 'Veuillez choisir une image (JPEG, PNG, WebP ou GIF).',
                    ),
                ],
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if (isset($view->children['categorie'])) {
            $view->children['categorie']->vars['category_suggestions'] = $options['category_suggestions'];
            $view->children['categorie']->vars['category_datalist_id'] = self::CATEGORY_DATALIST_ID;
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Evenement::class,
            'category_suggestions' => EventCategory::validationChoices(),
        ]);
        $resolver->setAllowedTypes('category_suggestions', 'array');
    }
}
