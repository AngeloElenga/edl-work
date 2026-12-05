<?php

namespace App\Services\Moderation;

use App\Enums\Currency;
use App\Models\JobOffer;
use App\Services\AI\AiService;
use App\Services\Features\Features;
use Illuminate\Support\Str;
use Throwable;

/**
 * Examen d'une offre publiée, pour aider l'équipe de modération (cahier §L, §5.4).
 * Règles simples toujours actives, puis avis de l'IA si elle est ouverte.
 * Le résultat est un signal pour un humain : aucune offre n'est suspendue automatiquement.
 */
class JobReviewService
{
    private const RISKS = ['low' => 0, 'medium' => 1, 'high' => 2];

    /** Indices d'arnaque fréquents à Kinshasa : argent demandé au candidat, contact hors plateforme. */
    private const MONEY_PATTERNS = [
        '/frais (de )?(dossier|d[’\']inscription|de formation|de traitement|de visite m[ée]dicale)/iu',
        '/(payer|verser|envoyer|d[ée]poser).{0,40}(avant|pour).{0,40}(entretien|dossier|candidature|embauche|recrutement)/iu',
        '/(m-?pesa|orange money|airtel money|afrimoney|mobile money)/iu',
        '/\b(caution|cotisation) (obligatoire|exig[ée]e|de)\b/iu',
    ];

    private const DISCRIMINATION_PATTERNS = [
        '/\b(tribu|ethnie|originaire (du|de la|des))\b/iu',
        '/\b(sexe|genre) ?(masculin|f[ée]minin) (exig[ée]|uniquement|seulement)/iu',
        '/\b(c[ée]libataire|sans enfants?) (exig[ée]|obligatoire|uniquement)/iu',
    ];

    public function __construct(private readonly AiService $ai, private readonly Features $features) {}

    /** @return array{risk: string, reasons: list<string>} */
    public function review(JobOffer $job): array
    {
        $text = implode("\n", array_filter([$job->title, $job->description, $job->missions, $job->requirements, $job->special_conditions]));
        $reasons = [];
        $risk = 'low';

        foreach (self::MONEY_PATTERNS as $pattern) {
            if (preg_match($pattern, $text, $found)) {
                $reasons[] = 'Argent demandé aux candidats ou paiement mobile évoqué : « '.Str::limit(trim($found[0]), 60).' ».';
                $risk = 'high';
                break;
            }
        }

        foreach (self::DISCRIMINATION_PATTERNS as $pattern) {
            if (preg_match($pattern, $text, $found)) {
                $reasons[] = 'Critère possiblement discriminatoire : « '.Str::limit(trim($found[0]), 60).' ».';
                $risk = $this->max($risk, 'medium');
                break;
            }
        }

        if (preg_match('/whats ?app/iu', $text) && preg_match('/\+?\d[\d\s]{8,}/', $text)) {
            $reasons[] = 'Contact demandé par WhatsApp en dehors de la plateforme.';
            $risk = $this->max($risk, 'medium');
        }

        $monthlyUsd = $job->salary_currency === Currency::Usd ? (int) $job->salary_max : 0;
        if ($monthlyUsd > 5000 && in_array($job->salary_period?->value, ['month', null], true)) {
            $reasons[] = 'Salaire inhabituellement élevé pour le marché local.';
            $risk = $this->max($risk, 'medium');
        }

        if ($this->features->enabled('ai_moderation') && $this->ai->available()) {
            try {
                $opinion = $this->ai->json('moderation', null, $this->prompt(), Str::limit($text, 6000), 600);
                $aiRisk = in_array($opinion['risk'] ?? null, array_keys(self::RISKS), true) ? $opinion['risk'] : 'low';
                foreach (array_slice((array) ($opinion['reasons'] ?? []), 0, 4) as $reason) {
                    if (is_string($reason) && $reason !== '') {
                        $reasons[] = 'IA : '.Str::limit($reason, 200);
                    }
                }
                $risk = $this->max($risk, $aiRisk);
            } catch (Throwable) {
                // L'IA est une aide : son absence n'empêche pas l'examen par les règles.
            }
        }

        $job->forceFill(['review_risk' => $risk, 'review_reasons' => $reasons ?: null, 'reviewed_at' => now()])->save();

        return ['risk' => $risk, 'reasons' => $reasons];
    }

    private function prompt(): string
    {
        return <<<'TXT'
Tu aides l'équipe de modération d'une plateforme d'emploi à Kinshasa (RDC).
Évalue le risque que l'offre suivante soit une arnaque ou contienne un contenu interdit :
argent demandé aux candidats (frais de dossier, formation payante obligatoire, paiement mobile), promesses irréalistes,
contact uniquement hors plateforme, critères discriminatoires (ethnie, religion, état civil, sexe sans justification), contenu abusif.
Tu ne décides rien : un humain vérifiera. Sois factuel et bref.
Format : {"risk": "low" | "medium" | "high", "reasons": ["raison courte en français", ...]}
TXT;
    }

    private function max(string $a, string $b): string
    {
        return self::RISKS[$a] >= self::RISKS[$b] ? $a : $b;
    }
}
