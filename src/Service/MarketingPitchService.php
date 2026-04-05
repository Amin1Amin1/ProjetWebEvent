<?php

namespace App\Service;

use App\Entity\Evenement;

/**
 * Métier IA : textes promotionnels à partir des champs catalogue (réponse éphémère, pas de stockage).
 */
class MarketingPitchService
{
    public function __construct(
        private readonly LlmClient $llmClient,
    ) {
    }

    /**
     * @return array{source: 'groq'|'openai'|'local', pitch: string, pitch_display: string, hint: string|null}
     */
    public function generate(Evenement $event, string $ton, string $canal, string $consigne): array
    {
        $cloud = $this->tryCloudLlm($event, $ton, $canal, $consigne);
        if (null !== $cloud) {
            return $this->withPitchDisplay($cloud);
        }

        return $this->withPitchDisplay($this->localPitch($event, $ton, $canal, $consigne));
    }

    /**
     * @param array{source: 'groq'|'openai'|'local', pitch: string, hint?: string|null} $row
     *
     * @return array{source: 'groq'|'openai'|'local', pitch: string, pitch_display: string, hint: string|null}
     */
    private function withPitchDisplay(array $row): array
    {
        $row['pitch_display'] = $this->renderPitchHtml($row['pitch']);
        $row['hint'] = $row['hint'] ?? null;

        return $row;
    }

    /**
     * Markdown léger (titres, listes, séparateur, **gras**) → HTML échappé pour affichage pro.
     */
    private function renderPitchHtml(string $pitch): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $pitch);
        if (false === $lines) {
            return '<p class="admin-pitch-p">'.htmlspecialchars($pitch, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</p>';
        }

        $parts = [];
        foreach ($lines as $line) {
            $line = rtrim((string) $line);
            if (preg_match('/^##\s+(.+)$/', $line, $m)) {
                $parts[] = '<h3 class="admin-pitch-h3">'.$this->escapeWithBold($m[1]).'</h3>';
            } elseif (preg_match('/^###\s+(.+)$/', $line, $m)) {
                $parts[] = '<h4 class="admin-pitch-h4">'.$this->escapeWithBold($m[1]).'</h4>';
            } elseif (preg_match('/^---+\s*$/', $line)) {
                $parts[] = '<hr class="admin-pitch-hr">';
            } elseif (preg_match('/^-\s+(.+)$/', $line, $m)) {
                $parts[] = '<div class="admin-pitch-row"><span class="admin-pitch-row-dot" aria-hidden="true"></span><div class="admin-pitch-row-body">'.$this->escapeWithBold($m[1]).'</div></div>';
            } elseif ('' === trim($line)) {
                $parts[] = '<div class="admin-pitch-spacer"></div>';
            } else {
                $parts[] = '<p class="admin-pitch-p">'.$this->escapeWithBold($line).'</p>';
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
     * @return array{source: 'groq'|'openai', pitch: string, hint: string|null}|null
     */
    private function tryCloudLlm(Evenement $event, string $ton, string $canal, string $consigne): ?array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'Tu es rédacteur pour TravelMate. Tu réponds en français. '
                    .'Tu renvoies UN JSON avec la clé "pitch" : texte structuré en Markdown (titres ##, listes, paragraphes courts) pour promouvoir l’événement. '
                    .'Inclus accroche, bénéfices, infos pratiques (date, prix catalogue, catégorie), et un appel à l’action. '
                    .'Ne invente pas de réductions ni de places si non fournies.',
            ],
            [
                'role' => 'user',
                'content' => json_encode([
                    'evenement' => [
                        'titre' => $event->getTitre(),
                        'description' => mb_substr($event->getDescription(), 0, 2800),
                        'categorie' => $event->getCategorie(),
                        'prix_public' => $event->getPrix(),
                        'date_reference' => $event->getDateEvenement()?->format('Y-m-d'),
                    ],
                    'consignes_redaction' => [
                        'ton' => $ton,
                        'canal_cible' => $canal,
                        'instructions_supplementaires' => $consigne ?: null,
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ],
        ];

        $llm = $this->llmClient->complete([
            'messages' => $messages,
            'temperature' => 0.65,
            'response_format' => ['type' => 'json_object'],
            'model_openai' => 'gpt-4o-mini',
        ]);

        if (null === $llm) {
            return null;
        }

        $obj = $this->decodeJsonObject($llm['content']);
        if (null === $obj) {
            return null;
        }

        $pitch = isset($obj['pitch']) && \is_string($obj['pitch']) ? trim($obj['pitch']) : '';
        if ('' === $pitch) {
            return null;
        }

        return [
            'source' => $llm['provider'],
            'pitch' => $pitch,
            'hint' => null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJsonObject(string $content): ?array
    {
        $t = trim($content);
        if (preg_match('/^```(?:json)?\s*([\s\S]*?)\s*```$/u', $t, $m)) {
            $t = trim($m[1]);
        }

        try {
            $o = json_decode($t, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return \is_array($o) ? $o : null;
    }

    /**
     * @return array{source: 'local', pitch: string, hint: string|null}
     */
    private function localPitch(Evenement $event, string $ton, string $canal, string $consigne): array
    {
        $intro = 'dynamique et direct' === $ton
            ? 'Prêt·e pour une expérience qui dépote ?'
            : 'Découvrez une proposition soignée pour votre agenda culturel.';

        $desc = trim(mb_substr($event->getDescription(), 0, 520));
        if (mb_strlen($event->getDescription()) > 520) {
            $desc .= '…';
        }

        $pitch = sprintf(
            "## %s\n\n**%s**\n\n%s\n\n---\n\n- **Catégorie** : %s\n- **Tarif indicatif** : %.2f €\n- **Date de référence** : %s\n- **Canal visé** : %s\n\n### Pourquoi venir ?\n\n%s\n\n### Réservez\n\nPlaces via TravelMate — parcours de réservation en ligne.\n",
            $event->getTitre(),
            $intro,
            $desc,
            $event->getCategorie() ?: '—',
            $event->getPrix(),
            $event->getDateEvenement()?->format('d/m/Y') ?? '—',
            $canal,
            '' !== trim($consigne) ? '**Brief équipe** : '.trim($consigne) : 'Une expérience à partager, seul·e ou à plusieurs.',
        );

        return [
            'source' => 'local',
            'pitch' => $pitch,
            'hint' => LlmClient::hasAnyCloudKey()
                ? null
                : 'IA cloud gratuite : clé sur https://console.groq.com/keys → GROQ_API_KEY dans .env.local. OpenAI (OPENAI_API_KEY) reste optionnel.',
        ];
    }
}
