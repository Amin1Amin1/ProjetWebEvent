<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Repository\ReservationEventRepository;

/**
 * Métier IA : brief stratégique opérationnel à partir du catalogue et des signaux (réponse éphémère).
 */
final class StrategicBriefIaService
{
    public function __construct(
        private readonly LlmClient $llmClient,
        private readonly PlanningService $planningService,
        private readonly PromotionService $promotionService,
        private readonly ReservationEventRepository $reservationRepository,
    ) {
    }

    /**
     * @return array{source: 'groq'|'openai'|'local', brief: string, brief_display: string, hint: string|null}
     */
    public function generate(Evenement $event, string $focus): array
    {
        $cloud = $this->tryCloud($event, $focus);
        if (null !== $cloud) {
            return $this->withBriefDisplay($cloud);
        }

        return $this->withBriefDisplay($this->localBrief($event, $focus));
    }

    /**
     * @param array{source: string, brief: string, hint?: string|null} $row
     *
     * @return array{source: string, brief: string, brief_display: string, hint: string|null}
     */
    private function withBriefDisplay(array $row): array
    {
        $row['brief_display'] = $this->renderBriefHtml($row['brief']);
        $row['hint'] = $row['hint'] ?? null;

        return $row;
    }

    /**
     * Markdown léger (##, ###, listes, **gras**) → HTML sécurisé pour la zone brief.
     */
    private function renderBriefHtml(string $text): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $text);
        if (false === $lines) {
            return '<p class="tm-brief-p">'.htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</p>';
        }

        $parts = [];
        foreach ($lines as $line) {
            $line = rtrim((string) $line);
            if (preg_match('/^##\s+(.+)$/', $line, $m)) {
                $parts[] = '<h3 class="tm-brief-h3">'.$this->escapeWithBold($m[1]).'</h3>';
            } elseif (preg_match('/^###\s+(.+)$/', $line, $m)) {
                $parts[] = '<h4 class="tm-brief-h4">'.$this->escapeWithBold($m[1]).'</h4>';
            } elseif (preg_match('/^---+\s*$/', $line)) {
                $parts[] = '<hr class="tm-brief-hr">';
            } elseif (preg_match('/^-\s+(.+)$/', $line, $m)) {
                $parts[] = '<div class="tm-brief-row"><span class="tm-brief-row-dot" aria-hidden="true"></span><div class="tm-brief-row-body">'.$this->escapeWithBold($m[1]).'</div></div>';
            } elseif ('' === trim($line)) {
                $parts[] = '<div class="tm-brief-spacer"></div>';
            } else {
                $parts[] = '<p class="tm-brief-p">'.$this->escapeWithBold($line).'</p>';
            }
        }

        return implode('', $parts);
    }

    private function escapeWithBold(string $segment): string
    {
        $e = htmlspecialchars($segment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return (string) preg_replace('/\*\*([^*]+)\*\*/u', '<strong>$1</strong>', $e);
    }

    /**
     * @return array{source: 'groq'|'openai', brief: string, hint: null}|null
     */
    private function tryCloud(Evenement $event, string $focus): ?array
    {
        $ctx = $this->buildContextBlock($event);
        $focusLine = '' !== trim($focus) ? "Priorité demandée par l’admin : {$focus}\n\n" : '';

        $messages = [
            [
                'role' => 'system',
                'content' => 'Tu es un consultant opérations pour une plateforme d’événements (TravelMate). '
                    .'Réponds en français, ton professionnel et concis. '
                    .'Structure avec des titres ## et des listes à puces. Pas de HTML. '
                    .'Propose des actions concrètes (pricing, promo, communication, capacité).',
            ],
            [
                'role' => 'user',
                'content' => $focusLine
                    ."Voici les données factuelles sur l’événement :\n\n{$ctx}\n\n"
                    .'Rédige un brief stratégique (risques, opportunités, 4 à 6 actions priorisées).',
            ],
        ];

        $out = $this->llmClient->complete(['messages' => $messages, 'temperature' => 0.45]);
        if (null === $out || '' === trim($out['content'])) {
            return null;
        }

        return [
            'source' => $out['provider'],
            'brief' => trim($out['content']),
            'hint' => null,
        ];
    }

    /**
     * @return array{source: 'local', brief: string, hint: string}
     */
    private function localBrief(Evenement $event, string $focus): array
    {
        $fill = $this->planningService->getFillRate($event);
        $remaining = $this->planningService->getRemainingSeats($event);
        $resa7 = $this->reservationRepository->countRecentReservations($event, 7);
        $promo = $this->promotionService->getBestActivePromotion($event);

        $lines = [
            '## Brief local (sans clé API)',
            '',
            '- Remplissage indicatif : '.round($fill, 1).' % — places restantes (planning) : '.$remaining.'.',
            '- Réservations enregistrées sur 7 j : '.$resa7.'.',
            $promo ? '- Promotion active : '.$promo->getReductionPourcentage().' %.' : '- Aucune promotion active détectée.',
            '',
            '## Actions suggérées',
        ];

        if ($fill < 45) {
            $lines[] = '- Renforcer la visibilité (newsletter, réseaux) et envisager une promo ciblée si la marge le permet.';
        }
        if ($fill >= 70) {
            $lines[] = '- Capitaliser sur la demande : ajuster finement le prix ou ouvrir une session supplémentaire si possible.';
        }
        if ($remaining <= 15 && $remaining > 0) {
            $lines[] = '- Dernières places : message d’urgence mesurée pour convertir sans dégrader l’image.';
        }
        $lines[] = '- Vérifier le parcours réservation (dates de session, clarté du prix TTC).';
        if ('' !== trim($focus)) {
            $lines[] = '- Tenir compte de la priorité admin : '.trim($focus);
        }

        return [
            'source' => 'local',
            'brief' => implode("\n", $lines),
            'hint' => 'Pour un brief rédigé par un modèle, configurez GROQ_API_KEY ou OPENAI_API_KEY dans .env.local.',
        ];
    }

    private function buildContextBlock(Evenement $event): string
    {
        $today = new \DateTimeImmutable('today');
        $dateEvt = \DateTimeImmutable::createFromInterface($event->getDateEvenement());
        $jours = max(0, (int) $today->diff($dateEvt)->format('%r%a'));

        $fill = $this->planningService->getFillRate($event);
        $remaining = $this->planningService->getRemainingSeats($event);
        $resa7 = $this->reservationRepository->countRecentReservations($event, 7);
        $promo = $this->promotionService->getBestActivePromotion($event);
        $tickets = $this->reservationRepository->countReservedTicketsForEvent($event);

        $promoLine = $promo
            ? 'Promotion active : '.$promo->getReductionPourcentage().' % du '.$promo->getDateDebut()->format('d/m/Y').' au '.$promo->getDateFin()->format('d/m/Y').'.'
            : 'Pas de promotion active.';

        return implode("\n", [
            'Titre : '.$event->getTitre(),
            'Catégorie : '.($event->getCategorie() ?? '—'),
            'Date événement : '.$dateEvt->format('d/m/Y').' (dans '.$jours.' jours).',
            'Prix catalogue : '.$event->getPrix().' EUR.',
            'Description (extrait) : '.$this->descriptionExcerpt($event->getDescription()),
            'Taux de remplissage (planning) : '.round($fill, 1).' %.',
            'Places restantes (planning) : '.$remaining.'.',
            'Billets vendus (total réservations) : '.$tickets.'.',
            'Nombre de réservations sur 7 jours : '.$resa7.'.',
            $promoLine,
        ]);
    }

    private function descriptionExcerpt(string $html): string
    {
        $plain = trim(strip_tags($html));

        return mb_strlen($plain) > 400 ? mb_substr($plain, 0, 400).'…' : $plain;
    }
}
