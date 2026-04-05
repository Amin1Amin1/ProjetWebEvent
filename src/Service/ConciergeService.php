<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Repository\EvenementRepository;

/**
 * Conseil d'orientation catalogue : appel LLM optionnel (aucune persistance) + scoring local en secours.
 */
class ConciergeService
{
    public function __construct(
        private readonly EvenementRepository $evenementRepository,
        private readonly LlmClient $llmClient,
    ) {
    }

    /**
     * @return array{
     *     source: 'groq'|'openai'|'local',
     *     narrative: string,
     *     events: list<Evenement>,
     *     hint: string|null
     * }
     */
    public function advise(string $preferences, ?float $maxBudget, ?string $categoryFilter): array
    {
        $catalog = $this->evenementRepository->findConciergeCatalog(80);
        if ('' !== ($categoryFilter ?? '')) {
            $catalog = array_values(array_filter(
                $catalog,
                static fn (Evenement $e) => $e->getCategorie() === $categoryFilter,
            ));
        }

        if ([] === $catalog) {
            return [
                'source' => 'local',
                'narrative' => 'Aucun événement ne correspond aux filtres choisis pour le moment.',
                'events' => [],
                'hint' => null,
            ];
        }

        $cloud = $this->tryCloudLlm($preferences, $maxBudget, $catalog);
        if (null !== $cloud) {
            return $cloud;
        }

        return $this->localAdvise($preferences, $maxBudget, $catalog);
    }

    /**
     * @param list<Evenement> $catalog
     *
     * @return array{source: 'groq'|'openai', narrative: string, events: list<Evenement>, hint: string|null}|null
     */
    private function tryCloudLlm(string $preferences, ?float $maxBudget, array $catalog): ?array
    {
        $payloadCatalog = [];
        foreach ($catalog as $e) {
            if (null === $e->getId()) {
                continue;
            }
            $payloadCatalog[] = [
                'id' => $e->getId(),
                'titre' => $e->getTitre(),
                'categorie' => $e->getCategorie(),
                'prix' => $e->getPrix(),
                'date' => $e->getDateEvenement()?->format('Y-m-d'),
            ];
        }

        $userBits = [
            'envies' => $preferences,
            'budget_max_euros' => $maxBudget,
            'consigne' => 'Choisis uniquement des id présents dans le catalogue. Maximum 5 id.',
        ];

        $messages = [
            [
                'role' => 'system',
                'content' => 'Tu es le conseiller voyage TravelMate. Tu réponds en français, ton professionnel et concis. '
                    .'Tu reçois un catalogue JSON d’événements (id, titre, categorie, prix, date). '
                    .'Tu dois renvoyer UN objet JSON avec les clés exactes : "commentaire" (string, 2 à 6 phrases) et "ids_evenements" (tableau d’entiers, sous-ensemble des id du catalogue). '
                    .'Ne invente pas d’id. Si le budget est indiqué, privilégie des événements dont le prix est inférieur ou égal.',
            ],
            [
                'role' => 'user',
                'content' => json_encode(
                    ['catalogue' => $payloadCatalog, 'demande' => $userBits],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
                ),
            ],
        ];

        $llm = $this->llmClient->complete([
            'messages' => $messages,
            'temperature' => 0.4,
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

        $narrative = isset($obj['commentaire']) && \is_string($obj['commentaire']) ? trim($obj['commentaire']) : '';
        $ids = $obj['ids_evenements'] ?? [];
        if (!\is_array($ids)) {
            $ids = [];
        }

        $validById = [];
        foreach ($catalog as $e) {
            if (null !== $e->getId()) {
                $validById[$e->getId()] = $e;
            }
        }

        $picked = [];
        foreach ($ids as $id) {
            if (!is_numeric($id)) {
                continue;
            }
            $i = (int) $id;
            if (isset($validById[$i])) {
                $picked[] = $validById[$i];
            }
        }
        $picked = array_slice($picked, 0, 5);

        if ('' === $narrative && [] === $picked) {
            return null;
        }

        if ('' === $narrative) {
            $narrative = 'Voici une sélection alignée sur votre demande et notre catalogue actuel.';
        }

        return [
            'source' => $llm['provider'],
            'narrative' => $narrative,
            'events' => $picked,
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
     * @param list<Evenement> $catalog
     *
     * @return array{source: 'local', narrative: string, events: list<Evenement>, hint: string|null}
     */
    private function localAdvise(string $preferences, ?float $maxBudget, array $catalog): array
    {
        $prefs = mb_strtolower(trim($preferences));
        $today = new \DateTimeImmutable('today');

        $scored = [];
        foreach ($catalog as $e) {
            $scored[] = [
                'e' => $e,
                's' => $this->scoreEvent($e, $prefs, $maxBudget, $today),
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $b['s'] <=> $a['s']);

        $positive = array_filter($scored, static fn (array $x) => $x['s'] > 0);
        $pick = [] !== $positive ? array_slice($positive, 0, 5) : array_slice($scored, 0, 4);

        $events = array_map(static fn (array $x) => $x['e'], $pick);

        $lines = [];
        $lines[] = 'Analyse heuristique locale (sans stockage) à partir de vos mots-clés, du budget indiqué et des dates à venir.';
        foreach ($events as $ev) {
            $lines[] = sprintf(
                '— %s (%s, %.2f €, le %s)',
                $ev->getTitre(),
                $ev->getCategorie() ?? '—',
                $ev->getPrix(),
                $ev->getDateEvenement()?->format('d/m/Y') ?? '—',
            );
        }

        return [
            'source' => 'local',
            'narrative' => implode("\n", $lines),
            'events' => $events,
            'hint' => LlmClient::hasAnyCloudKey()
                ? null
                : 'IA cloud gratuite : créez une clé sur https://console.groq.com/keys puis ajoutez GROQ_API_KEY dans .env.local. OpenAI (OPENAI_API_KEY) reste optionnel.',
        ];
    }

    private function scoreEvent(Evenement $e, string $prefs, ?float $maxBudget, \DateTimeImmutable $today): float
    {
        if ('' === $prefs) {
            return 1.0;
        }

        $s = 0.0;
        $cat = mb_strtolower((string) ($e->getCategorie() ?? ''));
        if ('' !== $cat && str_contains($prefs, $cat)) {
            $s += 40.0;
        }

        $titre = mb_strtolower($e->getTitre());
        foreach (preg_split('/\s+/u', $prefs) ?: [] as $w) {
            $w = trim($w, ".,;:!?\"'()[]");
            if (mb_strlen($w) < 3) {
                continue;
            }
            if (str_contains($titre, $w)) {
                $s += 12.0;
            }
            if (str_contains(mb_strtolower(mb_substr($e->getDescription(), 0, 280)), $w)) {
                $s += 6.0;
            }
        }

        if (null !== $maxBudget && $maxBudget > 0 && $e->getPrix() <= $maxBudget) {
            $s += 25.0;
        }

        $d = $e->getDateEvenement();
        if ($d instanceof \DateTimeInterface) {
            $ed = \DateTimeImmutable::createFromInterface($d)->setTime(0, 0);
            if ($ed >= $today) {
                $s += 8.0;
            }
        }

        return $s;
    }
}
