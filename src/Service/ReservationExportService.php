<?php

namespace App\Service;

use App\Entity\ReservationEvent;
use App\Repository\ReservationEventRepository;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export métier : extrait les réservations existantes en CSV (aucune nouvelle table).
 */
class ReservationExportService
{
    public function __construct(
        private readonly ReservationEventRepository $reservationEventRepository,
    ) {
    }

    public function buildCsvStreamResponse(?int $eventId = null): StreamedResponse
    {
        $rows = $this->reservationEventRepository->findForExport($eventId);
        $filename = 'reservations_travelmate_'.(new \DateTimeImmutable())->format('Y-m-d_His');
        if (null !== $eventId && $eventId > 0) {
            $filename .= '_event_'.$eventId;
        }
        $filename .= '.csv';

        $response = new StreamedResponse(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if (false === $out) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'id_reservation',
                'id_evenement',
                'evenement',
                'quantite',
                'prix_unitaire_base',
                'reduction_pct',
                'prix_unitaire_final',
                'total_paye',
                'date_reservation',
                'date_session_choisie',
                'code_ticket',
            ], ';');

            foreach ($rows as $r) {
                if (!$r instanceof ReservationEvent) {
                    continue;
                }
                $ev = $r->getEvenement();
                fputcsv($out, [
                    $r->getId(),
                    $ev?->getId(),
                    $ev?->getTitre() ?? '',
                    $r->getQuantite(),
                    number_format($r->getPrixUnitaireBase(), 2, '.', ''),
                    number_format($r->getReductionAppliquee(), 2, '.', ''),
                    number_format($r->getPrixUnitaireFinal(), 2, '.', ''),
                    number_format($r->getTotalPaye(), 2, '.', ''),
                    $r->getDateReservation()->format('Y-m-d H:i:s'),
                    $r->getDateSessionChoisie()?->format('Y-m-d') ?? '',
                    $r->getCodeTicket(),
                ], ';');
            }

            fclose($out);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');

        return $response;
    }
}
