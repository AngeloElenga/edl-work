# EDL Work — Contrat API recruteur

**Proposition non implémentée ni vérifiée sur Laravel.** Les interfaces et services TypeScript sont des préparations ; aucun écran n’est branché. Laravel reste la source de vérité. Le cahier v2.0 prescrit MariaDB alors que l'instruction précédente indique MySQL ; ce choix reste à arbitrer. Lire [authentification](authentication-api-contract.md) et [permissions](administrator-roles-permissions.md) avant intégration.

## Conventions communes

Base `NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api/v1` ; routes ci-dessous relatives à `/recruiter` sous cette base. Session Sanctum active et email vérifié pour toutes les routes ; CSRF sur mutations ; autorisations contrôlées par Laravel. Les erreurs, identifiants opaques string, dates ISO avec décalage, enveloppes `data`/`meta`, codes 400/401/403/404/409/419/422/429/500 et conventions cookies sont communs au contrat d’authentification. `404` masque aussi les ressources hors périmètre. Toutes les listes utilisent `page` (défaut 1, entier >=1), `per_page` (défaut 20, 1–100) ; filtres et tris inconnus : 422. `sort` accepte les noms listés ou leur préfixe `-`. Les GET n’ont pas de corps. `PATCH` : champ omis inchangé, `null` uniquement sur champs nullable ; objets inconnus et PATCH vide : 422. Toutes les données et permissions dépendent de la société active validée à chaque requête, sauf création d’entreprise et préférences/notifications personnelles.

**Société active :** `PATCH /auth/active-company` sélectionne une appartenance active et met à jour la session. `/auth/me` retourne les appartenances et `active_company_id` ; sans société active, les routes contextualisées répondent `409 NO_ACTIVE_COMPANY`. `POST /company` est accessible à un compte recruteur vérifié doté de `company.create_own` sans société active ; création atomique de la société et de son premier `recruitment_manager`, puis sélection en session. Si déjà active : `409 COMPANY_EXISTS` ; la création d’une société supplémentaire nécessite un futur parcours explicite. Sélection et ID soumis ne sont jamais des preuves d’accès.

Chaînes trimées : titre/nom/secteur/localisation 1–200 caractères, description/responsabilités/exigences/summary 1–10 000, notes/message 1–5 000 ; URL HTTP(S) maximum 2048 ; email valide maximum 254 ; `skills` maximum 50 chaînes non vides de 1–100 caractères ; `vacancies` entier 1–1000. Bornes proposées à valider. Les champs requis non vides ne peuvent être effacés sur offre publiée. Les autres éditions sont last-write-wins dans cette proposition ; utiliser `expected_status` pour la transition de candidature et définir un contrôle de version avant de permettre des éditions concurrentes critiques.

## Écarts au cahier officiel v2.0 — à résoudre avant intégration

Les modèles et routes ci-dessous restent la proposition actuellement reflétée par `lib/api/recruiter-types.ts` et `lib/api/recruiter.ts` ; ils ne satisfont pas encore l'ensemble du cahier et ne doivent pas être présentés comme son contrat final.

- **Offres (§B.1)** : le contrat ne représente pas le niveau d'études, les conditions particulières, la devise structurée CDF/USD, ni toutes les catégories de contrat exigées (stage académique/professionnel, alternance, temporaire). Temps plein/partiel et télétravail sont des dimensions distinctes : ne pas les assimiler à un contrat. Définir les champs, valeurs, validation et migration avec Laravel.
- **Pipeline (§B.3)** : les sept états proposés ne couvrent pas distinctement les neuf étapes officielles : nouvelle candidature, présélection, évaluation, entretien programmé, entretien effectué, sélection finale, offre d'emploi, recruté, refusé/clôturé. Aucun mapping automatique n'est approuvé ; `accepted` n'est pas une preuve d'embauche. Définir états/événements, transitions, concurrence, historique et rétrocompatibilité avant de modifier les types.
- **Candidatures (§B.2)** : contrat candidat pour postuler, lettre, questions/tests et retrait absent. **Entretiens (§B.4)** : calendrier, créneaux, confirmation, compte rendu, évaluation et historique absents ; la création ne démontre pas la livraison de rappels. **Entreprises (§A.4)** : champs légaux, documents, effectif, départements et vérification partiellement absents. Définir ressources, acteurs, permissions, validation, formats, pagination et erreurs avec l'équipe Laravel.

Aucune route supplémentaire n'est affirmée existante. Les détails de QR entretien sont une proposition séparée en fin de document.

## Ressources

- `Company`: `id`, `name`, `sector`, `location`, `website: string|null`, `description: string|null`, `created_at`, `updated_at`.
- `Job`: `id`, `title`, `category`, `description`, `responsibilities`, `requirements`, `skills: string[]`, `experience`, `location`, `contract`, `working_time`, `work_mode`, `salary_text: string|null`, `deadline: YYYY-MM-DD|null`, `vacancies`, `status`, `application_count`, `published_at: date-time|null`, `created_at`, `updated_at`. Sur brouillon `category`, `description`, `responsibilities`, `requirements`, `experience`, `location`, `contract`, `working_time`, `work_mode` sont nullable ; `skills` peut être vide et `vacancies` vaut 1 par défaut. Publication exige titre, catégorie, description, responsabilités, exigences, au moins une compétence, expérience, localisation, contrat, temps de travail, mode et nombre de postes. `salary_text` reste libre, sans interprétation monétaire.
- Énumérations : `status` offre `draft|published|archived` ; `experience` `entry|intermediate|experienced` ; `contract` `permanent|fixed_term|internship|freelance` ; `working_time` `full_time|part_time` ; `work_mode` `onsite|remote|hybrid`. Une ancienne valeur `full_time` dans `contract` doit être migrée vers `working_time`, avec contrat à renseigner : aucune migration n’est appliquée ici.
- `Application`: `id`, `job_id`, `job_title`, `candidate: { id, name, role, location }`, `status`, `received_at`, `updated_at`. Le détail candidat ajoute `summary` et `skills`; il n’expose ni contenu ni métadonnées de CV. Le CV binaire nécessite `applications.cv.view`. Valeurs : `new|under_review|shortlisted|interview|accepted|rejected|withdrawn`. `withdrawn` représente un retrait candidat et est terminal ; le recruteur ne peut pas le définir. De `new|under_review|shortlisted|interview`, transition vers un autre de ces états ou `accepted|rejected`; `accepted|rejected|withdrawn` sont terminaux. Une transition ne planifie pas d’entretien. La mise à jour compare atomiquement `expected_status` et retourne `409 STATUS_CONFLICT` en cas de concurrence ou `409 INVALID_TRANSITION` sinon.
- `Interview`: `id`, `application_id`, `candidate_name`, `job_title`, `starts_at`, `mode: in_person|video|phone`, `location_or_url: string|null`, `message: string|null`, `status: scheduled|cancelled`, `created_at`, `updated_at`. `starts_at` futur avec décalage ; pour `video`, URL HTTP(S) si fournie. Le fuseau du formulaire est choisi explicitement, puis converti avec son décalage ; DST doit être géré par l’interface.
- `TeamMember`: `id`, `name`, `email`, `role: recruitment_manager|recruiter`, `status: active`. `id` est l’identifiant opaque de l’appartenance, pas nécessairement celui de l’utilisateur. `Invitation`: `id`, `email`, même `role`, `status: pending|accepted|expired|revoked`, `expires_at`, `created_at`. Les invitations ne sont pas des membres actifs.
- `Notification`: `id`, `type`, `title`, `detail`, `target: {type: application, id}|null`, `read_at: date-time|null`, `created_at`. `NotificationPreferences`: `new_applications`, `interview_reminders`, `platform_news` booléens. Compte partagé : `AuthUser` du contrat d’authentification, pas une ressource recruteur distincte.

## Routes et permissions

Tous les succès objet utilisent `{data: ressource}` ; liste `{data: [...], meta: {...}}` ; `204` sans corps. `P` désigne les permissions atomiques exigées **toutes** ensemble ; permissions configurables, pas des rôles frontend. Tous les POST de commande listés avec `{}` exigent exactement un objet vide.

| Méthode et chemin relatif | P | Entrée et résultat |
|---|---|---|
| `GET /dashboard` | `recruiter.dashboard.view`, `applications.view`, `notifications.view_own` | `200` `{data:{stats:{active_jobs,applications,new_applications,shortlisted,interviews},recent_applications:Application[],recent_activity:Notification[]}}` ; tableaux max 5, activité uniquement du compte. |
| `GET /company` | `company.view` | `200 Company`. |
| `POST /company` | `company.create_own` | `{name,sector,location,website?,description?}` ; `201 Company`, règles de création ci-dessus. |
| `PATCH /company` | `company.manage` | Sous-ensemble des champs d’entrée valides ; `200 Company`. |
| `GET /jobs` | `jobs.view` | Pagination ; `status`, `search` max 200, `sort: created_at|title|updated_at` ; `200` liste Job. |
| `POST /jobs` | `jobs.create` | `{title,category?,description?,responsibilities?,requirements?,skills?,experience?,location?,contract?,working_time?,work_mode?,salary_text?,deadline?,vacancies?}` ; aucun status/ID/date/compteur ; `201` brouillon Job. |
| `GET /jobs/{job_id}` | `jobs.view` | `200 Job`. |
| `PATCH /jobs/{job_id}` | `jobs.update` | Sous-ensemble des champs d’entrée ; pas de status ; `200 Job`, `409` si archivée. |
| `DELETE /jobs/{job_id}` | `jobs.delete` | `204` uniquement brouillon sans candidature, sinon `409 JOB_NOT_DELETABLE`. |
| `POST /jobs/{job_id}/publish` | `jobs.publish` | `{}` ; `200 Job` si brouillon complet ; `422` erreurs par champ, `409` si non brouillon. |
| `POST /jobs/{job_id}/archive` | `jobs.archive` | `{}` ; `200 Job` si brouillon ou publiée ; `409` si déjà archivée. Plus visible publiquement ; restauration non définie. |
| `GET /applications` | `applications.view` | Pagination ; `status`, `job_id`, `search` max 200, `sort: received_at|updated_at` ; liste Application filtrée à la société. |
| `GET /applications/{application_id}` | `applications.view` | `200 Application` avec profil détaillé sans CV. |
| `GET /applications/{application_id}/candidate` | `applications.view` | `200 CandidateProfile` identique au profil du détail, sans CV. |
| `GET /applications/{application_id}/cv` | `applications.cv.view` | Binaire autorisé ; `Content-Type` réel, disposition inline seulement pour format sûr, `Cache-Control: private, no-store`; `404` si absent ou masqué. Aucun lien public permanent. |
| `PATCH /applications/{application_id}/status` | `applications.status.update` | `{status,expected_status}` ; `200 Application` ; `409` si conflit ou transition interdite ; `422` valeurs incorrectes. |
| `GET /applications/{application_id}/history` | `applications.view` | Pagination ; liste `{id,application_id,from_status: status|null,to_status: status,actor:{id,name},created_at}`. |
| `GET /applications/{application_id}/notes` | `applications.notes.view` | Pagination ; liste `{id,body,author:{id,name},created_at}`. |
| `POST /applications/{application_id}/notes` | `applications.notes.create` | `{body}` non vide ; `201` note ; notes privées à la société. |
| `GET /interviews` | `interviews.view` | Pagination ; `application_id`, `status`, `from`, `to`, `sort: starts_at` ; dates valides et `from <= to` ; liste Interview. |
| `POST /interviews` | `interviews.manage` | `{application_id,starts_at,mode,location_or_url?,message?}` ; `Idempotency-Key` obligatoire, 1–128 caractères ; `201 Interview`. |
| `PATCH /interviews/{interview_id}` | `interviews.manage` | Sous-ensemble de `starts_at,mode,location_or_url,message` ; `200 Interview`, `409` si annulé. |
| `POST /interviews/{interview_id}/cancel` | `interviews.manage` | `{}` ; `200 Interview`, `409` si déjà annulé. |
| `GET /team/members` | `team.view` | Pagination ; liste TeamMember. |
| `GET /team/invitations` | `team.view` | Pagination ; liste Invitation, aucun jeton. |
| `POST /team/invitations` | `team.manage` | `{email,role}` ; `201 Invitation` ; `409` si membre actif ou invitation en attente ; ne garantit pas livraison. |
| `PATCH /team/members/{member_id}` | `team.manage` | `{role}` ; `200 TeamMember` ; `409` si dernier manager actif rétrogradé. |
| `DELETE /team/members/{member_id}` | `team.manage` | `204` ; `409` si dernier manager actif retiré. |
| `DELETE /team/invitations/{invitation_id}` | `team.manage` | `204` ; `409` si déjà traitée. |
| `GET /notifications` | `notifications.view_own` | Pagination ; `unread` booléen ; tri `-created_at` ; liste des seules notifications du compte. |
| `PATCH /notifications/{notification_id}` | `notifications.update_own` | `{read: boolean}` ; `200 Notification`. |
| `GET /account/notification-preferences` | `account.view_own` | `200 NotificationPreferences`. |
| `PATCH /account/notification-preferences` | `account.update_own` | Sous-ensemble non vide de booléens ; `200 NotificationPreferences`. |

La lecture/modification du compte utilise exclusivement `GET/PATCH /api/v1/auth/me` ; le client `recruiterApi.account` délègue à ces mêmes routes. Le changement d’email n’est pas activé. L’historique, la transition et les vérifications de dernier manager doivent être transactionnels. Pour l’idempotence des entretiens : clé liée au compte, société, route et corps normalisé ; même clé et corps rejouent la réponse initiale, corps différent ou requête simultanée non terminée : `409`; conserver 24 heures (proposition), puis traiter une nouvelle clé comme une nouvelle demande. Ne pas afficher « invitation envoyée » sans état de livraison vérifié. Aucun jeton d’invitation ne doit être renvoyé au recruteur.

## Exemples

`POST /api/v1/recruiter/jobs` : `{ "title": "Chef de projet digital" }` → `201` :

```json
{"data":{"id":"job_123","title":"Chef de projet digital","category":null,"description":null,"responsibilities":null,"requirements":null,"skills":[],"experience":null,"location":null,"contract":null,"working_time":null,"work_mode":null,"salary_text":null,"deadline":null,"vacancies":1,"status":"draft","application_count":0,"published_at":null,"created_at":"2026-12-03T10:00:00Z","updated_at":"2026-12-03T10:00:00Z"}}
```

`PATCH /api/v1/recruiter/applications/app_123/status` : `{ "status": "under_review", "expected_status": "new" }` → `200` `{data: Application}` ; si état périmé : `409 {"message":"La candidature a changé.","code":"STATUS_CONFLICT"}`.

## Check-in QR d'entretien — proposition séparée

La planification d'un entretien ne réalise pas de check-in. Un brouillon de contrat d'émission candidat, révocation et consommation par le recruteur est décrit dans [l'état QR/NFC](../EDL_QR_NFC_IMPLEMENTATION_STATUS.md). La route recruteur proposée est `POST /api/v1/recruiter/interviews/{interview_id}/check-ins` ; elle exigerait une session active, un email vérifié, la société active, `interviews.manage`, CSRF et une clé d'idempotence. La validation et la consommation devraient être atomiques côté Laravel. Ce contrat n'est pas implémenté, les types `Interview` et `recruiterApi.interviews` ne l'exposent pas et aucune permission réelle n'est prouvée.

Avant branchement : valider énumérations et bornes avec Laravel ; définir notifications/invitations et conservation ; implémenter permissions et CSRF ; tester transactions, pagination, réponses réelles et accès inter-sociétés. Aucune garantie du backend ne peut être déduite de ce document.
