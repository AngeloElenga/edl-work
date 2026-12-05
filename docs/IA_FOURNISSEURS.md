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

## Diagnostic

`php artisan ai:test` interroge chaque fournisseur configuré (principal et secours) et indique la cause probable d'un échec, sans afficher les clés.

**`cURL error 60: SSL certificate problem`** (fréquent sous WampServer) : PHP n'a pas les certificats racine.
1. Télécharger `cacert.pem` depuis https://curl.se/docs/caextract.html, par exemple dans `C:\wamp64\cacert.pem`.
2. Dans **les deux** php.ini de la version PHP utilisée (celui d'Apache, via l'icône Wamp → PHP → php.ini, et celui de la ligne de commande `C:\wamp64\bin\php\phpX.Y.Z\php.ini`) :
   `curl.cainfo = "C:\wamp64\cacert.pem"` et `openssl.cafile = "C:\wamp64\cacert.pem"`.
3. Redémarrer WampServer, puis `php artisan ai:test`.
Ne jamais désactiver la vérification SSL.
