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
| 422 | `owner_protected` | Action impossible sur le propriétaire (transférer d'abord) |
| 409 | `already_member` | Déjà membre de l'organisation |
| 422 | `documents_missing` | Justificatifs manquants pour la vérification (`errors.documents`) |
| 409 | `verification_pending` | Vérification déjà en cours |
| 422 | `job_closed` | L'offre n'accepte plus de candidatures |
| 409 | `already_applied` | Déjà postulé à cette offre |
| 422 | `application_withdrawn` / `application_final` | Candidature retirée ou terminée |
| 422 | `job_suspended` | Offre suspendue par la modération |
| 409 | `resume_in_use` | CV joint à une candidature en cours |
| 409 | `interview_exists` | Un entretien est déjà en cours pour cette candidature |
| 422 | `qr_invalid` | QR modifié, expiré ou inconnu |
| 409 | `already_checked_in` | Candidat déjà enregistré |
| 422 | `check_in_window` | Hors de la plage d'une heure avant/après l'entretien |
| 422 | `interview_not_started` | Compte rendu avant l'heure de l'entretien |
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
| GET | `/api/v1/geo/provinces` | public | 26 provinces de la RDC |
| GET | `/api/v1/geo/cities?province=` | public | Villes et cités (voir docs/GEOGRAPHIE.md) |
| GET | `/api/v1/geo/communes?city_id=&city=&district=` | public | Communes d'une ville |
| GET | `/api/v1/geo/communes/{id}/quartiers` | public | Quartiers d'une commune |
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
| PUT | `/api/v1/me/profiles` | connecté (hors équipe) | `profiles[]` : `candidate`, `employer` (recruteur), `learner`, `provider`, `trainer` — remplace les profils choisis, sans toucher aux autres rôles |
| PUT | `/api/v1/auth/password` | connecté | `current_password` (si un mot de passe existe), `password`, `password_confirmation` ; déconnecte les autres appareils |
| GET | `/api/v1/me/consents` | connecté | État de chaque consentement (`needs_renewal` si nouvelle version des CGU) |
| PUT | `/api/v1/me/consents/{type}` | connecté | `granted` : true/false |
| POST | `/api/v1/me/contacts/{email\|phone}/request` | connecté | `value` → code envoyé sur la nouvelle coordonnée |
| POST | `/api/v1/me/contacts/{email\|phone}/verify` | connecté | `value`, `code` → coordonnée enregistrée et vérifiée |
| GET | `/api/v1/profiles/{edl_id}` | public | Profil d'une personne, filtré selon sa visibilité et le visiteur |
| GET | `/api/v1/organizations?q=&sector=&commune_id=&type=&verified=` | public | Annuaire paginé (vérifiées d'abord) |
| GET | `/api/v1/organizations/{slug}` | public | Fiche publique (sans RCCM/ID NAT/NIF) |
| POST | `/api/v1/organizations` | connecté | Création : `name`, `type` (`company`, `training_organization`), `registration_type` (`registered`, `informal`)… ; le créateur devient propriétaire |
| GET | `/api/v1/me/organizations` | connecté | Mes organisations et mon rôle |
| GET | `/api/v1/organizations/{id}/manage` | membres, agents de vérification | Vue interne (identifiants légaux, état de vérification, mon rôle) |
| PUT / DELETE | `/api/v1/organizations/{id}` | administrateur / propriétaire | Modification ; suppression avec `name_confirmation` |
| POST / DELETE | `/api/v1/organizations/{id}/logo` | administrateur | Logo |
| GET | `/api/v1/organizations/{id}/members` | membres | Membres et rôles |
| PUT / DELETE | `/api/v1/organizations/{id}/members/{user_id}` | administrateur | Changer le rôle, retirer |
| DELETE | `/api/v1/organizations/{id}/membership` | membre | Quitter (pas le propriétaire) |
| POST | `/api/v1/organizations/{id}/transfer-ownership` | propriétaire | `user_id` d'un membre |
| GET / POST | `/api/v1/organizations/{id}/invitations` | administrateur | Invitations en attente ; inviter par `identifier` (e-mail ou téléphone) et `role` |
| DELETE | `/api/v1/organizations/{id}/invitations/{inv}` | administrateur | Annuler |
| GET | `/api/v1/me/invitations` | connecté | Invitations reçues sur mes coordonnées vérifiées |
| POST | `/api/v1/me/invitations/{inv}/accept` ou `/decline` | invité | Accepter ou refuser |
| GET / POST | `/api/v1/organizations/{id}/documents` | administrateur | Justificatifs (`type`, `file` : pdf, jpg, png, 5 Mo) sur disque privé |
| GET / DELETE | `/api/v1/organizations/{id}/documents/{doc}` | administrateur, agents | Téléchargement protégé ; suppression avant examen |
| POST | `/api/v1/organizations/{id}/verification` | administrateur | Demande de vérification |
| GET | `/api/v1/admin/organizations/verifications?status=` | `organizations.verify` | File des vérifications |
| GET | `/api/v1/admin/organizations/{id}` | `organizations.verify` | Dossier : organisation et justificatifs |
| POST | `/api/v1/admin/organizations/{id}/verification/approve` ou `/reject` | `organizations.verify` | `note` ; refus avec `reason` (visible par l'organisation) |
| POST | `/api/v1/admin/organizations/{id}/suspend` ou `/reactivate` | `organizations.manage` | `reason` obligatoire |
| GET | `/api/v1/jobs` | public | Recherche : `q`, `category_id`, `contract_type`, `workplace_type`, `education_level`, `commune_id`, `organization` (slug), `salary_min` + `currency`, `lat` + `lng` + `radius_km` (autour de moi), `sort` (`recent`, `distance`, `deadline`) |
| GET | `/api/v1/jobs/{slug}` | public | Détail ; si connecté : `saved`, `applied` |
| GET | `/api/v1/job-categories` | public | Catégories d'emploi |
| GET / POST | `/api/v1/organizations/{id}/jobs` | recruteur+ | Offres de l'organisation (tous états) ; création en brouillon |
| GET / PUT / DELETE | `/api/v1/manage/jobs/{id}` | recruteur+ | Détail interne, modification, suppression (brouillon sans candidature) |
| POST | `/api/v1/manage/jobs/{id}/publish` ou `/close` | recruteur+ | Publier, clôturer |
| GET | `/api/v1/manage/jobs/{id}/applications?status=` | recruteur+ | Candidatures reçues (profil, CV, réponses, historique) |
| GET | `/api/v1/manage/jobs/{id}/board` | recruteur+ | Nombre de candidatures par étape (Kanban) |
| GET | `/api/v1/manage/applications/{id}` | recruteur+ | Candidature |
| PUT | `/api/v1/manage/applications/{id}/status` | recruteur+ | `status` (9 étapes), `comment` interne |
| GET | `/api/v1/manage/applications/{id}/resume` | recruteur+ | Téléchargement protégé du CV |
| POST | `/api/v1/jobs/{id}/apply` | connecté | `resume_id`, `cover_letter`, `answers[]` |
| POST / DELETE | `/api/v1/jobs/{id}/save` | connecté | Sauvegarder / retirer |
| GET | `/api/v1/me/applications` | connecté | Mes candidatures |
| GET | `/api/v1/me/applications/{id}` | connecté | Détail et étapes franchies |
| POST | `/api/v1/me/applications/{id}/withdraw` | connecté | Retirer |
| GET | `/api/v1/me/saved-jobs` | connecté | Offres sauvegardées |
| GET / POST | `/api/v1/me/resumes` | connecté | Mes CV (pdf, doc, docx, 5 Mo, 5 au plus) |
| POST | `/api/v1/me/resumes/{id}/default` | connecté | CV par défaut |
| GET / DELETE | `/api/v1/me/resumes/{id}` | connecté | Télécharger, supprimer (impossible s'il est joint à une candidature en cours) |
| POST | `/api/v1/admin/jobs/{id}/suspend` ou `/restore` | `jobs.moderate` | Modération motivée |
| POST | `/api/v1/manage/applications/{id}/interviews` | recruteur+ | Proposer : `type` (`in_person`, `video`, `phone`), `slots[]` (1 à 5), `location` ou `video_link`, `duration_minutes`, `instructions` |
| GET | `/api/v1/organizations/{id}/interviews?from=&to=&status=` | recruteur+ | Calendrier des entretiens |
| GET | `/api/v1/manage/interviews/{id}` | recruteur+ | Détail, compte rendu |
| PUT | `/api/v1/manage/interviews/{id}/slots` | recruteur+ | Nouveaux créneaux |
| POST | `/api/v1/manage/interviews/{id}/cancel` | recruteur+ | `reason` ; le candidat est prévenu |
| POST | `/api/v1/manage/interviews/check-in` | recruteur+ | Scan du QR : `token` |
| POST | `/api/v1/manage/interviews/{id}/report` | recruteur+ | `report`, `rating` (1 à 5), `recommendation` (`hire`, `maybe`, `no_hire`) |
| POST | `/api/v1/manage/interviews/{id}/no-show` | recruteur+ | Candidat absent |
| GET | `/api/v1/me/interviews` | connecté | Mes entretiens |
| POST | `/api/v1/me/interviews/{id}/confirm` | candidat | `slot_id` |
| POST | `/api/v1/me/interviews/{id}/other-slots` | candidat | `message` : demander d'autres créneaux |
| POST | `/api/v1/me/interviews/{id}/cancel` | candidat | `reason` |
| GET | `/api/v1/me/interviews/{id}/qr` | candidat | QR de check-in (`token`, valable 2 min, à actualiser) |
| GET | `/api/v1/me/notifications?unread=&category=` | connecté | Cloche : notifications paginées, `meta.unread` |
| GET | `/api/v1/me/notifications/unread-count` | connecté | Nombre de non lues |
| POST | `/api/v1/me/notifications/{id}/read` | connecté | Marquer lue |
| POST | `/api/v1/me/notifications/read-all` | connecté | Tout marquer comme lu |
| DELETE | `/api/v1/me/notifications/{id}` | connecté | Supprimer |
| GET / PUT | `/api/v1/me/notification-preferences` | connecté | E-mail et SMS par catégorie : `preferences[]` = `{category, channel, enabled}` |
| GET | `/api/v1/features` | public | Fonctionnalités ouvertes pour le visiteur ou l'utilisateur connecté (`{"jobs": true, "skills": false, …}`) |
| * | `/api/v1/admin/*` | équipe EDL + double authentification | Administration |
| GET | `/api/v1/admin/features` | permission `features.manage` | Tous les interrupteurs, leur état et le nombre de comptes pilotes |
| PUT | `/api/v1/admin/features/{clé}` | `features.manage` | `mode` (`off`, `pilot`, `on`), `reason` (obligatoire, inscrit au journal d'audit) |
| GET / POST | `/api/v1/admin/features/{clé}/pilot` | `features.manage` | Comptes pilotes ; ajout par `edl_id` |
| DELETE | `/api/v1/admin/features/{clé}/pilot/{edl_id}` | `features.manage` | Retire un compte du pilote |

## Organisations

- Types : entreprise ou organisme de formation. Statut : **immatriculée** (RCCM, ID NAT) ou **activité non immatriculée** (indépendants, petites structures).
- Rôles internes : `owner` (un seul, se transmet), `admin`, `recruiter`, `member`. Seul le propriétaire nomme des administrateurs ; un administrateur ne modifie pas un autre administrateur.
- Invitation par e-mail ou téléphone ; acceptée uniquement depuis le compte dont cette coordonnée est **vérifiée**. Valable 14 jours.
- Vérification : badge « Entreprise immatriculée vérifiée » (RCCM + ID NAT exigés) ou « Activité vérifiée » (preuve d'activité). Une activité non immatriculée n'obtient jamais le premier badge. Modifier le nom ou les identifiants légaux retire la vérification.
- Justificatifs : disque privé, jamais d'URL publique, téléchargement réservé aux administrateurs de l'organisation et aux agents de vérification.
- Une organisation suspendue disparaît de l'annuaire et ne peut plus être modifiée.

## EDL Jobs

- Offre : brouillon → publiée → clôturée (réouverture possible). Une offre disparaît des recherches à sa date limite, si elle est clôturée ou suspendue, ou si son organisation est suspendue.
- Salaire indicatif en USD ou CDF, avec période (mois, jour, heure, mission) ; peut être masqué au public.
- Questions personnalisées (10 au plus), obligatoires ou non ; la question est enregistrée avec la réponse.
- Recherche « autour de moi » : distance à vol d'oiseau (Haversine), rayon de 0,5 à 100 km, tri par distance. Interrupteur `geo_radius_search`.
- Pipeline : `new`, `preselected`, `assessment`, `interview_scheduled`, `interview_done`, `final_selection`, `offer`, `hired`, `rejected`/`closed`, plus `withdrawn` (candidat uniquement). Chaque changement est historisé avec son auteur et un commentaire interne que le candidat ne voit pas.
- Postuler partage avec l'organisation les coordonnées **vérifiées** du candidat et son profil professionnel. Une candidature par offre ; impossible de postuler à sa propre organisation.

## Entretiens et check-in QR

- L'entreprise propose 1 à 5 créneaux ; le candidat en confirme un ou demande d'autres créneaux. Proposer un entretien fait passer la candidature à « Entretien programmé » ; le compte rendu la fait passer à « Entretien effectué ».
- Le lien de visioconférence n'est montré au candidat qu'après confirmation. Le compte rendu, la note et la recommandation restent internes.
- QR de check-in : jeton signé par le serveur, valable 2 minutes, délivré seulement d'une heure avant à une heure après le début. Le scan vérifie la signature, l'expiration, l'organisation du recruteur et l'horaire ; un seul check-in par entretien ; journal d'audit. Interrupteur `interview_qr_checkin`.
- Rappels automatiques au candidat la veille (24 h) et 2 h avant : `php artisan interviews:remind`, lancé toutes les 15 minutes par le planificateur. Envoi sur l'e-mail vérifié, et par SMS si l'interrupteur `notify_sms` est ouvert.

## Notifications

- Toujours enregistrées dans l'application (cloche, historique, lu / non lu). Chaque notification a une catégorie, un titre, un texte et un `link` : le chemin de la page à ouvrir dans le frontend.
- E-mail et SMS en plus, selon les préférences de chacun et uniquement vers des coordonnées vérifiées ; SMS seulement si l'interrupteur `notify_sms` est ouvert.
- Catégories : `applications`, `interviews`, `organizations`, `security` (toujours active), `news` (exige aussi le consentement `marketing`). Par défaut : e-mail pour candidatures et organisations, e-mail + SMS pour entretiens et sécurité, rien pour les actualités.
- Événements actuels : nouvelle candidature (équipe de recrutement), changement d'étape (candidat, sans les commentaires internes), entretiens (proposé, confirmé, annulé, rappels), invitation à une organisation, résultat de vérification.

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

## Signalements et back-office

**Signaler** (utilisateur connecté) : `POST /reports` avec `subject_type` (`user`, `organization`, `job`), `subject_id` (EDL-ID ou identifiant public ; slug accepté pour organisations et offres), `reason` (`scam`, `fake_profile`, `fake_job`, `payment_requested`, `harassment`, `inappropriate`, `discrimination`, `other`), `description` facultative. 10 signalements par 24 h (429). Un signalement encore ouvert sur le même élément renvoie 409 `already_reported`. On ne peut pas se signaler soi-même (422 `invalid_report`). Le signalé ne connaît jamais l'auteur.

**Administration** (préfixe `/admin`, équipe EDL avec double authentification) :

| Méthode | Route | Permission | Rôle |
|---|---|---|---|
| GET | `/admin/overview` | équipe | Indicateurs : utilisateurs, organisations, offres, candidatures (taux d'aboutissement), entretiens, signalements ouverts |
| GET | `/admin/users?q=&status=&role=` | users.view | Recherche par nom, e-mail, téléphone ou EDL-ID |
| GET | `/admin/users/{id}` | users.view | Fiche : organisations, 20 dernières connexions, historique des sanctions |
| POST | `/admin/users/{id}/suspend` | users.manage | `reason` (10 caractères min.) ; révoque tous les jetons. Interdit sur soi-même ; seul un admin suspend un admin |
| POST | `/admin/users/{id}/reactivate` | users.manage | `reason` |
| PUT | `/admin/users/{id}/staff-roles` | roles.manage | `roles` (admin, moderator, verification_agent, finance_agent), `reason`. Les rôles fonctionnels sont conservés ; impossible de retirer son propre rôle admin |
| GET | `/admin/reports?status=open&subject_type=` | reports.handle | File des signalements (plus anciens d'abord), avec le nombre de signalements ouverts sur le même élément |
| POST | `/admin/reports/{id}/handle` | reports.handle | `decision` (`resolved` ou `dismissed`), `note` |
| GET | `/admin/audit-logs?action=&actor=&from=&to=` | audit.view | Journal d'audit, `action` filtre par préfixe (ex. `user.`) |

Chaque action d'administration est inscrite au journal d'audit avec son motif.



## Correspondance et intelligence artificielle

- **Correspondance expliquée** (interrupteur `ai_matching`, sans fournisseur d'IA) : score sur 100 calculé à partir des compétences (40), de l'expérience (20), du niveau d'études (15), de la distance (15) et de la disponibilité (10). Un critère inconnu n'est ni compté ni pénalisant. Chaque critère a son explication. Aucun tri éliminatoire.
  - `GET /jobs/{slug}` ajoute `match` pour l'utilisateur connecté (hors équipe).
  - `GET /me/job-suggestions` : 10 offres ouvertes les plus proches du profil (hors offres déjà postulées).
  - `GET /manage/jobs/{id}/applications` et `/manage/applications/{id}` ajoutent `match`.
  - `GET /manage/jobs/{id}/suggested-candidates` : 20 candidats ayant accepté `profile_discovery`, profil non privé.
- **Assistants IA** (fournisseur choisi dans `.env` : `AI_PROVIDER=anthropic|openai`, sinon 503 `ai_unavailable`) :
  - `GET /ai/status` : `available`.
  - `POST /organizations/{id}/ai/job-draft` (`ai_job_writing`, recruteur+) : `title`, `notes`, `contract_type`, `workplace_type` → proposition de description, missions, profil, compétences.
  - `POST /me/resumes/{id}/read` (`ai_cv_parsing`) : consentement `ai_processing` obligatoire (422 `consent_required`) ; PDF (paquet `smalot/pdfparser`) ou .docx → proposition à valider.
  - `POST /manage/applications/{id}/ai-summary` (`ai_application_summary`) : consentement du candidat obligatoire ; ni nom ni coordonnées envoyés.
  - Limites : 10 demandes/minute, `AI_DAILY_LIMIT_PER_USER` par jour (429 `ai_limit_reached`), plafond mensuel `AI_MONTHLY_BUDGET_CENTS`. Chaque appel est journalisé dans `ai_requests` (coût, durée, statut), jamais son contenu.
- **Modération** : à chaque publication ou modification d'une offre publiée, examen par règles (argent demandé, paiement mobile, contact WhatsApp, critères discriminatoires, salaire irréaliste) puis par l'IA si `ai_moderation` est ouvert. Résultat `review_risk` (`low`, `medium`, `high`) : un signal pour l'équipe, jamais une sanction automatique.
  - `GET /admin/jobs/review?risk=` et `POST /admin/jobs/{id}/review/clear` (`reason`) — permission `jobs.moderate`.

## Comptes de l'équipe et comptes personnels

- Un compte de l'équipe d'administration (admin, modérateur, agents) ne postule pas, ne crée pas d'organisation, n'en rejoint pas et n'a pas de profils : erreur 403 `staff_account`. Il travaille dans l'administration.
- Un compte personnel a un ou plusieurs profils. Postuler ajoute le profil `candidate` ; créer une organisation, ou la rejoindre comme recruteur ou administrateur, ajoute le profil `employer`.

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

## Localisation et fournisseurs d'IA

Référentiel géographique, règles de localisation et routes d'administration : `docs/GEOGRAPHIE.md`. Fournisseurs d'IA (Gemini, Grok, secours) : `docs/IA_FOURNISSEURS.md`. Formations (Module D) : `docs/FORMATIONS.md`.
