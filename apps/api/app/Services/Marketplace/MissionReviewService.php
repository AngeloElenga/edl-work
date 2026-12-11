<?php

namespace App\Services\Marketplace;

use App\Models\Mission;
use App\Services\AI\AiService;
use App\Services\Features\Features;
use Illuminate\Support\Str;
use Throwable;

/**
 * Examen d'une mission publiée pour aider la modération (cahier §L, §5.4).
 * Règles simples toujours actives, puis avis de l'IA si elle est ouverte. Un signal pour un humain.
 */
class MissionReviewService
{
    private const RISKS = ['low' => 0, 'medium' => 1, 'high' => 2];

    /** Arnaques fréquentes : argent demandé au prestataire avant la mission, contact hors plateforme. */
    private const MONEY_PATTERNS = [
        '/frais (de )?(dossier|d[’\']inscription|de candidature|de traitement|d[’\']acc[èe]s)/iu',
        '/(payer|verser|envoyer|d[ée]poser).{0,40}(avant|pour).{0,40}(mission|contrat|devis|march[ée]|travail)/iu',
        '/\b(caution|garantie financi[èe]re) (obligatoire|exig[ée]e|à verser)\b/iu',
    ];

    public function __construct(private readonly AiService $ai, private readonly Features $features) {}

    /** @return array{risk: string, reasons: list<string>} */
    public function review(Mission $mission): array
    {
        $text = implode("\n", array_filter([$mission->title, $mission->description, $mission->deliverables]));
        $reasons = [];
        $risk = 'low';

        foreach (self::MONEY_PATTERNS as $pattern) {
            if (preg_match($pattern, $text, $found)) {
                $reasons[] = 'Argent demandé aux prestataires : « '.Str::limit(trim($found[0]), 60).' ».';
                $risk = 'high';
                break;
            }
        }

        if (preg_match('/whats ?app|t[ée]l[ée]gram/iu', $text) && preg_match('/\+?\d[\d\s]{8,}/', $text)) {
            $reasons[] = 'Contact demandé en dehors de la plateforme.';
            $risk = $this->max($risk, 'medium');
        }

        if (preg_match('/\b(arme|munition|drogue|chanvre|faux (diplôme|document|billet)|piratage)\b/iu', $text, $found)) {
            $reasons[] = 'Activité possiblement illicite : « '.$found[0].' ».';
            $risk = 'high';
        }

        if ($this->features->enabled('ai_moderation') && $this->ai->available()) {
            try {
                $opinion = $this->ai->json('moderation', null, <<<'TXT'
Tu aides l'équipe de modération d'une plateforme de sous-traitance à Kinshasa (RDC).
Évalue le risque que la mission suivante soit une arnaque ou demande une activité interdite :
argent demandé au prestataire, promesses irréalistes, contact uniquement hors plateforme, activité illégale, contenu abusif.
Tu ne décides rien : un humain vérifiera. Sois factuel et bref.
Format : {"risk": "low" | "medium" | "high", "reasons": ["raison courte en français", ...]}
TXT, Str::limit($text, 6000), 600);
                $aiRisk = in_array($opinion['risk'] ?? null, array_keys(self::RISKS), true) ? $opinion['risk'] : 'low';
                foreach (array_slice((array) ($opinion['reasons'] ?? []), 0, 4) as $reason) {
                    if (is_string($reason) && $reason !== '') {
                        $reasons[] = 'IA : '.Str::limit($reason, 200);
                    }
                }
                $risk = $this->max($risk, $aiRisk);
            } catch (Throwable) {
                // L'IA est une aide : les règles suffisent sans elle.
            }
        }

        $mission->forceFill(['review_risk' => $risk, 'review_reasons' => $reasons ?: null])->save();

        return ['risk' => $risk, 'reasons' => $reasons];
    }

    private function max(string $a, string $b): string
    {
        return self::RISKS[$a] >= self::RISKS[$b] ? $a : $b;
    }
}
