# EDL Work — Conventions de l'API

Base : `/api/v1`. Toutes les réponses sont en JSON, même sans en-tête `Accept`.

## Authentification

- Laravel Sanctum, **jetons** pour le web et le mobile.
- Côté web, le jeton n'est jamais lisible par le navigateur : Next.js le garde dans un cookie `httpOnly` et relaie les appels via sa couche serveur (`app/bff`). Pas d'appel direct du navigateur vers Laravel, donc pas de CORS à ouvrir.
- Routes privées : middleware `auth:sanctum` + `active` (bloque les comptes suspendus ou fermés).
- Laravel est la seule autorité sur les permissions. Le menu du frontend n'est qu'un confort.

## Format des réponses

Succès :

```json
{ "data": { ... }, "message": "facultatif", "meta": { "facultatif": "pagination…" } }
```

Liste paginée : `{ "data": [...], "links": {...}, "meta": { "current_page": 1, "per_page": 20, "total": 132 } }`.

Erreur :

```json
{ "message": "Message lisible en français", "code": "code_stable", "errors": { "champ": ["message"] } }
```

`errors` n'apparaît que pour les erreurs de validation (422). Le frontend se base sur `code`, jamais sur `message`.

| HTTP | `code` | Cas |
|---|---|---|
| 400 | `bad_request` | Requête invalide |
| 401 | `unauthenticated` | Non connecté ou jeton invalide |
| 403 | `forbidden` | Pas la permission |
| 403 | `account_inactive` | Compte suspendu ou fermé |
| 404 | `not_found` | Ressource ou route inconnue |
| 405 | `method_not_allowed` | Mauvaise méthode HTTP |
| 409 | `conflict` | Conflit (ex. doublon) |
| 422 | `validation_failed` | Données invalides |
| 429 | `too_many_requests` | Limite de requêtes atteinte (en-tête `Retry-After`) |
| 500 | `server_error` | Erreur interne (détails seulement en mode debug) |

Erreur métier spécifique : `throw new ApiException('Message.', 'code_metier', 409);`

## Identifiants

- `id` exposé = `public_id` (UUID). L'identifiant interne numérique n'est **jamais** exposé.
- `edl_id` : identifiant public lisible `EDL-XXXX-XXXX`, immuable.

## Données

- Téléphones au format E.164 (`+243812345678`), normalisés côté serveur.
- E-mails en minuscules.
- Dates en ISO 8601, stockées en UTC ; affichage en heure de Kinshasa côté client.
- Montants : entier en plus petite unité + devise `USD` ou `CDF`.

## Limites de requêtes

- `api` : 120 requêtes/minute par utilisateur (ou par IP si non connecté).
- `auth` : 10/minute par IP et 5/minute par identifiant (connexion, inscription, OTP).

## Endpoints disponibles

| Méthode | Route | Accès | Rôle |
|---|---|---|---|
| GET | `/api/v1/health` | public | État de l'API et de la base |
| GET | `/api/v1/geo/communes?district=` | public | 24 communes de Kinshasa |
| GET | `/api/v1/geo/communes/{slug}/quartiers` | public | Quartiers d'une commune |
| GET | `/api/v1/me` | connecté | Utilisateur courant, profils, permissions |

## Rôles et permissions

Définis dans `app/Enums/PlatformRole.php` et `app/Enums/Permission.php`, créés par `RolesAndPermissionsSeeder` (idempotent).

| Rôle | Permissions |
|---|---|
| `admin` | toutes |
| `moderator` | users.view, jobs.moderate, content.moderate, reports.handle |
| `verification_agent` | users.view, identity.verify, organizations.verify |
| `finance_agent` | finance.view, finance.reconcile |
| `candidate`, `learner`, `provider`, `trainer` | aucune : leurs actions sont contrôlées par des policies d'appartenance |

Les rôles dans une organisation (propriétaire, recruteur…) sont portés par l'appartenance à l'organisation, pas par Spatie.
