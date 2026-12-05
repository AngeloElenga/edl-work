# Fournisseurs d'IA

`AI_PROVIDER` : none | anthropic | openai | gemini | grok
`AI_FALLBACK_PROVIDER` : fournisseur essayé si le principal échoue (quota gratuit épuisé, panne). Chaque essai est journalisé dans `ai_requests` (sans contenu).

| Fournisseur | Variables | Point d'accès |
|---|---|---|
| Google AI Studio (Gemini) | `GEMINI_API_KEY`, `GEMINI_MODEL` (défaut `gemini-flash-latest`), `GEMINI_REASONING_EFFORT` (défaut low), `GEMINI_EXTRA_TOKENS` (défaut 1024) | `generativelanguage.googleapis.com/v1beta/openai/chat/completions` |
| xAI (Grok) | `XAI_API_KEY`, `XAI_MODEL` (défaut `grok-4.7`) | `api.x.ai/v1/chat/completions` |
| Anthropic | `ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL` | API Messages |
| OpenAI ou compatible | `OPENAI_API_KEY`, `OPENAI_MODEL`, `OPENAI_URL` | chat completions |

Règles :
- Les clés vont uniquement dans `apps/api/.env`, jamais dans Git.
- Offre gratuite Gemini : Google peut utiliser les contenus envoyés pour améliorer ses produits. Tests avec des données fictives uniquement (CV inventés, offres fictives) ; jamais de vraies données de candidats avant un compte payant.
- Les modèles « qui réfléchissent » consomment des jetons avant de répondre : `*_EXTRA_TOKENS` évite les réponses vides.
- Le budget mensuel (`AI_MONTHLY_BUDGET_CENTS`) et la limite quotidienne par utilisateur s'appliquent à tous les fournisseurs.
