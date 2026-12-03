# EDL Work — État QR et NFC

## Mise à jour frontend

Des écrans d’aperçu du check-in candidat et recruteur sont maintenant accessibles depuis les entretiens. Ils ne génèrent aucun QR, n’activent pas la caméra et ne valident ou n’enregistrent aucune présence. Les capacités métier décrites ci-dessous restent non commencées.

## Périmètre et constat

Référence : cahier officiel v2.0 §§B.4, D.8, G.1–G.4 et §8. Cette analyse est limitée au dépôt frontend, aux dépendances `package.json`, aux routes `app/[...path]/page.tsx`, aux composants d'entretien `components/candidate-pages.tsx`, `components/recruiter-pages.tsx`, `components/recruiter-preview-forms.tsx` et aux services `lib/api/`. La recherche des termes QR, NFC, scan et APIs de lecture dans le code et les dépendances n'a révélé aucune implémentation. Aucun dépôt Laravel, Flutter ni matériel NFC n'a été inspecté : leur état externe est inconnu.

| Usage demandé | Phase | Génération / association | Scan | Validation serveur | Expiration / révocation | Anti-rejeu | Journal | Statut ici |
|---|---:|---|---|---|---|---|---|---|
| Check-in d'entretien | 1 | Absentes | Absent | Non constatée | Non constatées | Non constaté | Non constaté | NOT STARTED |
| Présence en formation par QR | 2 | Absentes | Absent | Non constatée | Non constatées | Non constaté | Non constaté | NOT STARTED |
| Vérification de certificat de formation | 2 | Absentes | Absent | Non constatée | Non constatées | Non constaté | Non constaté | NOT STARTED |
| QR dynamique EDL Pass | 4 | Absentes | Absent | Non constatée | Non constatées | Non constaté | Non constaté | NOT STARTED |
| Carte NFC physique | 4 | Association absente | Aucun parcours matériel | Non constatée | Non constatées | Non constaté | Non constaté | NOT STARTED |

« Non constaté » signifie absence de preuve dans le périmètre inspecté, pas preuve que tous les systèmes externes en sont dépourvus. Aucune de ces fonctions n'est opérationnelle ou testée ici ; un QR affiché seul, un UID NFC ou une étiquette NDEF copiable ne prouvent ni l'identité ni l'authenticité.

## Proposition de contrat — check-in entretien (phase 1)

**Brouillon à valider avec l'équipe Laravel et le cahier officiel. Aucune route ci-dessous n'existe dans le frontend ou n'a été vérifiée sur Laravel.** Le parcours est volontairement distinct de l'EDL Pass et des certificats. Les conventions d'authentification, base `/api/v1`, CSRF, JSON et erreurs sont celles de `api/authentication-api-contract.md` ; les identifiants sont opaques et les dates ISO 8601. Session active, email vérifié et autorisation serveur sont requis. Pas de logique métier de substitution dans Next.js.

- **Émettre** : `POST /api/v1/candidate/interviews/{interview_id}/check-in-credential`, corps `{}` ; réservé au candidat titulaire de l'entretien, permission proposée `candidate.manage_own`, entretien présentiel `scheduled` et fenêtre d'émission définie côté serveur. `201 {"data":{"token":"<secret opaque>","expires_at":"<ISO-8601>"}}` ; `Cache-Control: private, no-store`. Le token est aléatoire, à courte durée et sans données personnelles ; seul son empreinte est conservée côté serveur. Une nouvelle émission invalide atomiquement les identifiants précédents non utilisés. Limites de débit et durées sont à fixer avant déploiement. Le QR encode uniquement le token, jamais une URL dont les logs ou analytics pourraient conserver le secret. Aucune confirmation d'identité physique n'est déduite du token.
- **Révoquer** : `POST /api/v1/candidate/interviews/{interview_id}/check-in-credential/revoke`, corps `{}` ; même propriétaire et mêmes contrôles, `204` même en l'absence de jeton actif. Annulation de l'entretien, suspension de compte ou modification pertinente invalident aussi les jetons actifs. La définition précise des modifications concernées reste à valider.
- **Scanner et consommer** : `POST /api/v1/recruiter/interviews/{interview_id}/check-ins`, corps `{"token":"<secret opaque>"}` ; session, CSRF, société active et permission existante `interviews.manage`, contrôle de l'appartenance et de l'entretien côté Laravel. En-tête `Idempotency-Key` obligatoire, 1–128 caractères. `201 {"data":{"id":"<check-in-id>","interview_id":"<interview-id>","checked_in_at":"<ISO-8601>"}}`. Le serveur vérifie l'entretien et l'éligibilité du candidat, l'expiration, la révocation et la fenêtre autorisée puis consomme une seule fois le jeton et crée l'événement **dans la même transaction**. Pas d'endpoint GET qui réalise un check-in. Le scanner soumet seulement à cet endpoint de confiance : ne pas ouvrir automatiquement une URL lue.
- **Concurrence et retries** : une seule consommation est possible, y compris lors de scans simultanés. Une même clé, liée à l'acteur, à la société, à la route et au corps normalisé, rejoue pendant 24 h la réponse initiale après revérification de l'autorisation ; corps différent ou opération encore en cours : `409`. Une autre clé après consommation : `409 CHECK_IN_UNAVAILABLE`. Toute comparaison de corps liée au token doit utiliser une empreinte protégée et non enregistrer le secret en clair.
- **Erreurs** : conventions communes `400`, `401`, `403`, `404`, `419`, `422`, `429` et `500`. Pour le scan, token expiré, révoqué, utilisé, invalide ou entretien annulé : réponse générique `409 CHECK_IN_UNAVAILABLE` sans divulguer les données du candidat ; erreurs par champ pour format invalide `422 VALIDATION_ERROR`. Un ID d'entretien hors société retourne `404`. Rate limiting et journalisation des échecs sont nécessaires sans enregistrer le token ou l'image QR.
- **Vie privée et audit** : aucun token dans URL, logs, analytics ou stockage persistant navigateur. En mémoire seulement, affichage en environnement authentifié et masquage à la fermeture ; `no-store`. Journal côté Laravel : événement, horodatage serveur, acteur autorisé, entreprise, entretien, résultat et corrélation, sans secret ni données excessives. Définir la durée de conservation, les droits de consultation et un recours manuel accessible. `201` signifie présence enregistrée, pas identité vérifiée.

La fenêtre d'émission et de scan, taille/format du token, règles de réémission après présence, approbation des permissions, sécurité du lecteur et interface candidat/recruteur restent des décisions à valider. Aucun type, client ou écran check-in n'est livré comme intégré par ce document.

## Présence en formation — phase 2

Le §8 prévoit explicitement la **présence QR**, à distinguer de la vérification d'un certificat. Les inscriptions, sessions, droits des organisateurs, contrôle des horaires, anti-rejeu et journal sont à définir et à implémenter côté Laravel. Ce parcours n'est ni conçu en détail ni opérationnel dans ce dépôt.

## Certificat — phase 2

Un futur QR pourrait contenir une référence publique opaque non porteuse de données personnelles ; Laravel retournerait uniquement les informations de certificat consenties et son état actuel. Émission, association à une formation, contrôle d'intégrité, accès, invalidation/révocation et journal restent à concevoir. À la différence du check-in, la consultation peut être répétable : ne pas appliquer automatiquement une règle d'usage unique. Aucun certificat n'est actuellement émis ou vérifié.

## EDL Pass et NFC — phase 4

Le §G.1 exige une génération périodique, un **jeton signé par le serveur**, une courte expiration, l'anti-réutilisation, la vérification de l'utilisateur et la journalisation du scan. Le jeton opaque proposé pour le check-in phase 1 ne constitue pas à lui seul l'implémentation de cette exigence du Pass. Le §G.4 ajoute contrôle horaire, lutte contre les captures réutilisées, détection des scans anormaux, historique et cohérence GPS lorsque nécessaire : recueillir et conserver la localisation uniquement avec une finalité et un consentement adaptés (§H.1). Concevoir preuves, consentement, rotation, révocation et vérification d'état côté Laravel en minimisant les données divulguées. Le QR dynamique seul ne prouve pas l'identité humaine.

Pour NFC, le §G.2 exige une carte physique personnalisée, un identifiant technique sécurisé, une association au compte, une révocation en cas de perte et une réassociation après remplacement. Évaluer les capacités cryptographiques de la carte et le modèle de menace ; un UID ou tag statique est copiable et n'est jamais une preuve d'identité. Prévoir validation serveur, contrôle supplémentaire si nécessaire, compatibilité réelle des appareils/navigateurs, HTTPS, consentement et alternative sans NFC. Aucun matériel n'est simulé.

## Tests nécessaires avant toute activation

Auth et isolation interentreprise ; émission non autorisée ; token expiré, révoqué, modifié ou lié à un autre entretien ; annulation et suspension ; scans simultanés ; répétition avec même et nouvelle clé ; absence de secret dans logs/caches ; conditions réseau, caméra refusée, accessibilité et reprise manuelle. Les usages certificat, Pass et NFC requièrent leurs propres tests de sécurité et, pour NFC, des tests sur appareils et cartes réels.
