<?php

namespace App\Form;

use App\Entity\Evenement;
use App\Entity\ReservationEvent;
use App\Repository\ReservationEventRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

class CheckInType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $refreshReservations = function (FormInterface $form, ?Evenement $evenement): void {
            if ($form->has('reservation')) {
                $form->remove('reservation');
            }

            $form->add('reservation', EntityType::class, [
                'class' => ReservationEvent::class,
                'label' => 'Réservation / ticket',
                'placeholder' => $evenement instanceof Evenement
                    ? 'Choisir une réservation dans la liste'
                    : 'Sélectionne d’abord un événement',
                'required' => true,
                'choice_label' => static fn (ReservationEvent $r): string => self::reservationChoiceLabel($r),
                'query_builder' => function (ReservationEventRepository $repo) use ($evenement) {
                    $qb = $repo->createQueryBuilder('r')
                        ->orderBy('r.dateReservation', 'DESC');

                    if ($evenement instanceof Evenement) {
                        $qb->andWhere('r.evenement = :e')
                            ->setParameter('e', $evenement);
                    } else {
                        $qb->andWhere('1 = 0');
                    }

                    return $qb;
                },
                'constraints' => [
                    new NotBlank(message: 'Choisis une réservation dans la liste.'),
                ],
                'attr' => [
                    'class' => 'form-select',
                    'data-checkin-reservation' => '1',
                ],
            ]);
        };

        $builder->add('evenement', EntityType::class, [
            'class' => Evenement::class,
            'choice_label' => 'titre',
            'label' => 'Événement',
            'placeholder' => 'Sélectionner un événement',
            'constraints' => [new NotBlank(message: 'Choisis un événement.')],
            'attr' => ['class' => 'form-select', 'data-checkin-event' => '1'],
        ]);

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($refreshReservations): void {
            $data = $event->getData();
            $evenement = \is_array($data) ? ($data['evenement'] ?? null) : null;
            $refreshReservations($event->getForm(), $evenement instanceof Evenement ? $evenement : null);
        });

        $builder->get('evenement')->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use ($refreshReservations): void {
            $refreshReservations($event->getForm()->getParent(), $event->getForm()->getData());
        });

        $builder->add('quantite', IntegerType::class, [
            'label' => 'Quantité à faire entrer',
            'data' => 1,
            'attr' => ['min' => 1, 'max' => 9999],
            'constraints' => [
                new Range(min: 1, max: 9999, notInRangeMessage: 'La quantité doit être entre {{ min }} et {{ max }}.'),
            ],
        ]);
        $builder->add('agent', TextType::class, [
            'label' => 'Agent',
            'constraints' => [
                new NotBlank(message: 'Indique l’agent qui effectue le contrôle.'),
                new Length(max: 100),
            ],
            'attr' => ['placeholder' => 'Nom ou code agent', 'maxlength' => 100],
        ]);
        $builder->add('note', TextareaType::class, [
            'label' => 'Note',
            'required' => false,
            'constraints' => [new Length(max: 255)],
            'attr' => ['rows' => 3, 'placeholder' => 'Optionnel (incident, remarque…)', 'maxlength' => 255],
        ]);
    }

    public static function reservationChoiceLabel(ReservationEvent $r): string
    {
        $session = $r->getDateSessionChoisie();
        $sessionPart = $session ? $session->format('d/m/Y') : 'session n/d';

        return sprintf(
            '#%d · %s · %d place(s) · %s · %s €',
            $r->getId(),
            $r->getCodeTicket(),
            $r->getQuantite(),
            $sessionPart,
            number_format($r->getTotalPaye(), 2, ',', ' ')
        );
    }
}
