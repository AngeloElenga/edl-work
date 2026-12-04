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
| 409 | `conflict` | Conflit |
| 409 | `account_exists` | E-mail ou téléphone déjà utilisé par un compte vérifié |
| 401 | `invalid_credentials` | Identifiant ou mot de passe incorrect |
| 403 | `contact_unverified` | Identifiant pas encore vérifié |
| 422 | `otp_invalid` | Code faux, expiré ou déjà utilisé |
| 422 | `otp_locked` | 5 essais épuisés, demander un nouveau code |
| 429 | `otp_cooldown` | Nouveau code demandé trop tôt (`Retry-After`) |
| 429 | `otp_limit_reached` | Trop de codes en une heure |
| 422 | `mfa_invalid` | Code de l'application ou de secours incorrect ou déjà utilisé |
| 422 | `mfa_locked` / `mfa_challenge_expired` | Défi épuisé ou expiré : recommencer la connexion |
| 403 | `mfa_setup_required` | Équipe EDL sans double authentification |
| 403 | `mfa_required_for_staff` | L'équipe EDL ne peut pas désactiver la double authentification |
| 409 | `contact_taken` | Coordonnée déjà utilisée par un autre compte vérifié |
| 422 | `already_verified` | Coordonnée déjà vérifiée sur ce compte |
| 422 | `consent_required` | Consentement obligatoire ou manquant pour cette action |
| 403 | `feature_disabled` | Fonctionnalité coupée par un interrupteur |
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
- `auth-send` (inscription, connexion par mot de passe, envoi de code) : 10/minute par IP et 5/minute par identifiant.
- `auth-verify` (vérification de code) : 20/minute par IP. Chaque code accepte en plus 5 essais au maximum.

## Codes à usage unique (OTP)

- 6 chiffres, valables 10 minutes, 5 essais maximum, un seul code actif par usage.
- 60 secondes minimum entre deux envois, 5 envois maximum par heure et par destinataire.
- Jamais stockés en clair (empreinte HMAC).
- Envoi par SMS si l'identifiant est un téléphone, par e-mail sinon. En développement, le SMS est écrit dans `storage/logs/laravel.log` et le code est aussi renvoyé dans le champ `dev_code` (environnement `local` uniquement).
- Les demandes de code (`otp/resend`, `login/otp`, `password/forgot`) répondent toujours la même chose, que le compte existe ou non.

## Parcours d'authentification

1. **Inscription** : `POST /auth/register` → compte créé sans jeton, code envoyé (SMS en priorité).
2. **Vérification** : `POST /auth/verify` → identifiant vérifié, niveau de confiance 2, jeton délivré.
3. **Connexion** : `POST /auth/login` (mot de passe) ou `POST /auth/login/otp` puis `POST /auth/login/otp/verify` (code).
4. **Mot de passe oublié** : `POST /auth/password/forgot` puis `POST /auth/password/reset` → toutes les sessions sont fermées.

Le champ `identifier` accepte un e-mail ou un téléphone (`0812345678`, `+243 81 234 56 78`…). `device_name` nomme l'appareil (ex. « Chrome sur Android »). Un jeton est valable 30 jours.

## Endpoints disponibles

| Méthode | Route | Accès | Rôle |
|---|---|---|---|
| GET | `/api/v1/health` | public | État de l'API et de la base |
| GET | `/api/v1/geo/communes?district=` | public | 24 communes de Kinshasa |
| GET | `/api/v1/geo/communes/{slug}/quartiers` | public | Quartiers d'une commune |
| GET | `/api/v1/me` | connecté | Utilisateur courant, profils, permissions |
| POST | `/api/v1/auth/register` | public | Inscription : `first_name`, `last_name`, `phone` et/ou `email`, `password` (facultatif), `profiles[]`, `terms` |
| POST | `/api/v1/auth/verify` | public | Vérifie le code d'inscription : `identifier`, `code`, `device_name` → jeton |
| POST | `/api/v1/auth/otp/resend` | public | Renvoi d'un code : `identifier`, `purpose` (`verification`, `login`, `password_reset`) |
| POST | `/api/v1/auth/login` | public | Connexion : `identifier`, `password`, `device_name` → jeton |
| POST | `/api/v1/auth/login/otp` | public | Demande un code de connexion : `identifier` |
| POST | `/api/v1/auth/login/otp/verify` | public | Connexion par code : `identifier`, `code`, `device_name` → jeton |
| POST | `/api/v1/auth/password/forgot` | public | Demande un code de réinitialisation : `identifier` |
| POST | `/api/v1/auth/password/reset` | public | `identifier`, `code`, `password`, `password_confirmation` |
| POST | `/api/v1/auth/logout` | connecté | Ferme la session courante |
| GET | `/api/v1/auth/sessions` | connecté | Appareils connectés (`current` = celui-ci) |
| DELETE | `/api/v1/auth/sessions/{id}` | connecté | Déconnecte un appareil |
| DELETE | `/api/v1/auth/sessions` | connecté | Déconnecte tous les autres appareils |
| GET | `/api/v1/auth/login-history` | connecté | 50 dernières connexions (réussies et échouées) |
| POST | `/api/v1/auth/mfa/challenge` | public | 2e étape de connexion : `challenge_token`, `code` (application ou code de secours) → jeton |
| GET | `/api/v1/auth/mfa` | connecté | État de la double authentification (`enabled`, `required`) |
| POST | `/api/v1/auth/mfa/setup` | connecté | Génère le secret et l'adresse `otpauth://` à afficher en QR code |
| POST | `/api/v1/auth/mfa/confirm` | connecté | `code` → active la protection, renvoie 8 codes de secours (une seule fois) |
| POST | `/api/v1/auth/mfa/recovery-codes` | connecté | `code` → nouveaux codes de secours |
| DELETE | `/api/v1/auth/mfa` | connecté | `code` → désactive (refusé pour l'équipe EDL) |
| GET / PUT | `/api/v1/me/profile` | connecté | Profil personnel et professionnel, localisation, disponibilité, langues, visibilité |
| POST / DELETE | `/api/v1/me/avatar` | connecté | Photo de profil (`avatar` : jpg, png, webp, 2 Mo max) |
| PUT | `/api/v1/me/skills` | connecté | `skills[]` : `{name, level}` — remplace la liste |
| GET | `/api/v1/skills?q=` | public | Suggestions de compétences |
| GET / POST | `/api/v1/me/experiences` | connecté | Expériences ; `PUT` et `DELETE` sur `/me/experiences/{id}` |
| GET / POST | `/api/v1/me/educations` | connecté | Études et diplômes ; `PUT` et `DELETE` sur `/me/educations/{id}` |
| GET | `/api/v1/me/consents` | connecté | État de chaque consentement (`needs_renewal` si nouvelle version des CGU) |
| PUT | `/api/v1/me/consents/{type}` | connecté | `granted` : true/false |
| POST | `/api/v1/me/contacts/{email\|phone}/request` | connecté | `value` → code envoyé sur la nouvelle coordonnée |
| POST | `/api/v1/me/contacts/{email\|phone}/verify` | connecté | `value`, `code` → coordonnée enregistrée et vérifiée |
| GET | `/api/v1/profiles/{edl_id}` | public | Profil d'une personne, filtré selon sa visibilité et le visiteur |
| GET | `/api/v1/features` | public | Fonctionnalités ouvertes pour le visiteur ou l'utilisateur connecté (`{"jobs": true, "skills": false, …}`) |
| * | `/api/v1/admin/*` | équipe EDL + double authentification | Administration |
| GET | `/api/v1/admin/features` | permission `features.manage` | Tous les interrupteurs, leur état et le nombre de comptes pilotes |
| PUT | `/api/v1/admin/features/{clé}` | `features.manage` | `mode` (`off`, `pilot`, `on`), `reason` (obligatoire, inscrit au journal d'audit) |
| GET / POST | `/api/v1/admin/features/{clé}/pilot` | `features.manage` | Comptes pilotes ; ajout par `edl_id` |
| DELETE | `/api/v1/admin/features/{clé}/pilot/{edl_id}` | `features.manage` | Retire un compte du pilote |

## Interrupteurs de fonctionnalités

Liste et états par défaut : `apps/api/config/features.php` (comptes, modules, GPS, IA, notifications, langues). Trois états :

- `off` : coupée pour tout le monde ;
- `pilot` : ouverte aux comptes pilotes choisis et à l'équipe EDL (pour tester) ;
- `on` : ouverte à tous.

Côté code : `app(Features::class)->enabled('cle', $user)` ou le middleware `->middleware('feature:cle')`, qui répond `403 feature_disabled`. Une clé absente de la configuration lève une erreur (protection contre les fautes de frappe).

Depuis le serveur : `php artisan features` (liste) et `php artisan features skills on`.

## Double authentification

- Obligatoire pour l'équipe EDL (`admin`, `moderator`, `verification_agent`, `finance_agent`) : sans elle, l'administration répond `403 mfa_setup_required`. Facultative pour les autres.
- Compatible avec Google Authenticator, Microsoft Authenticator, Authy (TOTP, 6 chiffres, 30 secondes). Un code ne peut servir qu'une fois.
- Quand elle est active, toute connexion (mot de passe, code SMS, vérification) renvoie `{"mfa_required": true, "challenge_token": "...", "expires_in": 300}` au lieu du jeton. 5 essais par défi.
- 8 codes de secours à usage unique, stockés sous forme d'empreinte.

## Profil et visibilité

Groupes réglables dans `visibility` : `profile`, `contact`, `location`, `experiences`, `educations`, `skills`. Valeurs : `public`, `members` (connectés), `private`. Par défaut : coordonnées privées, localisation visible des membres, le reste public. Un profil `private` est introuvable pour les autres.

Jamais publiés : date de naissance, position GPS précise, coordonnées non vérifiées. Les coordonnées GPS exigent le consentement `geolocation` ; le retirer efface la position.

## Consentements

Types : `terms`, `privacy` (obligatoires, enregistrés à l'inscription avec leur version), `geolocation`, `ai_processing`, `marketing`, `profile_discovery`. Chaque décision ajoute une ligne à l'historique ; rien n'est modifié ni effacé. Changer `EDL_TERMS_VERSION` ou `EDL_PRIVACY_VERSION` oblige chacun à accepter de nouveau.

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
