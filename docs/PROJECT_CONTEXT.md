# EDL Work — Contexte du projet

> Document de référence à relire au début de chaque session de travail.
> Référence fonctionnelle : **Cahier des charges EDL v2.0**. En cas de contradiction avec un autre document, le cahier des charges l'emporte, sauf décision contraire consignée au §8 ci-dessous.

---

## 1. Le produit

**Electronic Digital Lab (EDL)** est une plateforme professionnelle intégrée, lancée à Kinshasa (RDC), qui réunit emploi, formation, sous-traitance, identité professionnelle numérique et transactions.

Principe directeur : **Apprendre → Développer ses compétences → Faire ses preuves → Être recommandé → Trouver un emploi ou une mission → Évoluer.**

Signature : *EDL — Connecter les compétences aux opportunités.*

Développement : **développeur solo**, de façon séquentielle, un module à la fois.

---

## 2. Pile technique (figée)

| Couche | Technologie | Emplacement |
|---|---|---|
| Backend / API | Laravel 13, PHP 8.3+ | `apps/api` |
| Base de données | **MySQL 8** | via WampServer en local |
| Authentification API | Laravel Sanctum, jetons (web via BFF Next.js en cookie httpOnly, mobile en stockage sécurisé) | `apps/api` |
| Rôles et permissions | spatie/laravel-permission | `apps/api` |
| Cache et files d'attente | Redis (plus tard ; driver `database` en local au départ) | — |
| Temps réel | Laravel Reverb (plus tard) | — |
| Stockage fichiers | Disque local privé en dev, stockage objet compatible S3 en production | — |
| Frontend web | Next.js 16, React 19, TypeScript, Tailwind 4, shadcn/ui | `apps/web` |
| Mobile | Flutter (plus tard, après le pilote web) | `apps/mobile` |
| Documentation API | OpenAPI / Swagger | `docs/` |
| Versionnement | Git / GitHub | racine |

Règles d'architecture :
- **Monolithe modulaire** Laravel, pas de microservices. Chaque domaine (Identity, Recruitment, Interviews, Notifications, Administration…) a ses frontières claires.
- API versionnée sous **`/api/v1`**, réponses JSON standardisées, erreurs centralisées, pagination, filtres, rate limiting.
- **Laravel décide de toutes les permissions.** Next.js et Flutter n'affichent que ce que l'API autorise.
- Aucune règle métier dupliquée entre Laravel, Next.js et Flutter.
- Fichiers privés (CV, justificatifs) jamais exposés par une URL publique permanente : téléchargement via route autorisée ou URL signée à durée courte.
- Montants : entiers en plus petite unité + devise (`USD` / `CDF`), jamais de flottants.

---

## 3. Acteurs et rôles

Un même compte (un EDL-ID) peut cumuler plusieurs profils. Pas de colonne `role` unique dans `users`.

### 3.1 Profils fonctionnels d'un utilisateur

| Libellé (interface) | Clé technique |
|---|---|
| Candidat | `candidate` |
| Apprenant | `learner` |
| **Prestataire** | `provider` |
| Formateur | `trainer` |

### 3.2 Organisations (entités, pas des rôles d'utilisateur)

| Libellé | Type technique |
|---|---|
| Entreprise | `company` |
| Organisme de formation | `training_organization` |

Rôles d'un membre au sein d'une organisation : `owner`, `admin`, `recruiter`, `member` (liste extensible). Une organisation n'accède jamais aux données d'une autre.

« Propriétaire » (`owner`) = **gestionnaire principal du compte de l'organisation sur la plateforme**, pas le propriétaire juridique. Pour une grande institution (ex. une banque), c'est la personne mandatée (RH, communication) ; la propriété se **transfère** quand elle change de poste.

### 3.2 bis Ce que peut faire un compte (`capabilities` dans `/me`)

| Capacité | Qui | Effet |
|---|---|---|
| `recruit` | profil Recruteur, ou rôle owner/admin/recruiter dans une organisation | rubriques Organisations ; **ne postule pas**, pas de suggestions d'emploi ; Candidat et Recruteur exclusifs |
| `seek_jobs` | compte personnel qui ne recrute pas | rubriques Emploi (candidatures, favoris, entretiens) |
| `teach` | profil Formateur, formateur désigné d'une formation, ou gestionnaire d'un organisme de formation | rubrique Enseignement (`/espace/enseignement`, `GET /me/teaching`) |

Personne ne postule à une offre de sa propre organisation, même simple membre (`own_organization`). Les comptes de l'équipe EDL ne postulent pas (`staff_account`). La fiche d'une offre renvoie `apply_blocked` pour afficher la raison.

### 3.3 Équipe EDL (back-office)

| Libellé | Clé technique |
|---|---|
| Administrateur EDL | `admin` |
| Modérateur | `moderator` |
| Agent de vérification | `verification_agent` |
| Agent financier | `finance_agent` |

### 3.4 Niveaux de confiance (EDL-ID)

1. Compte créé.
2. Coordonnées vérifiées.
3. Identité contrôlée.
4. Profil professionnel vérifié.
5. Organisation vérifiée.

Vérifier un téléphone n'est pas vérifier une identité. Un compte vérifié n'est jamais présenté comme une garantie absolue.

**EDL-ID** : identifiant public unique, non séquentiel, immuable, distinct de l'`id` interne. Format proposé : `EDL-XXXX-XXXX` (alphabet sans caractères ambigus) — à valider.

---

## 4. Modules (cahier des charges §3)

| Module | Nom | Phase |
|---|---|---|
| A | Inscription, authentification, profils | 1 |
| B | Emploi et recrutement (ATS) | 1 |
| C | Marketplace de sous-traitance | 3 |
| D | Formations en ligne et en présentiel | 2 |
| E | Passeport professionnel | 4 |
| F | Réseau professionnel | 5 |
| G | Pass QR / NFC | 1 (QR check-in entretien) puis 4 |
| H | Géolocalisation et mobilité (GPS) | 1, puis 3 et 5 — voir §5.3 |
| I | Messagerie et notifications | 1 (notifications) |
| J | Finances et paiements | 2–3, après validation juridique et partenaire |
| K | Espace entreprise / RH | 5 |
| L | Administration et supervision | 1 (base) |
| IA | Intelligence artificielle (transversal, §4.1 du cahier) | 1, puis chaque module — voir §5.4 |

---

## 5. Phase en cours : PHASE 1 — MVP Emploi et Identité

Périmètre exact (cahier §8) :

- EDL-ID.
- Inscription par **téléphone ou email**, OTP, acceptation des CGU, choix des profils, détection des doublons.
- Authentification : connexion, OTP, MFA pour les comptes sensibles, sessions, appareils, historique des connexions, récupération, déconnexion à distance.
- Profils personnels et professionnels, avec visibilité des données sensibles selon autorisation.
- Profils entreprises, membres, invitations, justificatifs, parcours de vérification adapté aux petites structures.
- Offres d'emploi (tous les champs du §B.1, devise USD/CDF).
- Candidatures (CV, lettre, questions spécifiques, suivi, retrait).
- Tableau de recrutement Kanban.
- Entretiens (créneaux, confirmation, rappels, compte rendu, évaluation).
- Notifications (internes et email d'abord ; SMS après choix du fournisseur).
- **QR Code de check-in d'entretien** : jeton signé par le serveur, expiration courte, usage unique, contrôle horaire, journalisé.
- Back-office de base : utilisateurs, modération des offres, signalements, journal d'audit.

### 5.1 Pipeline de candidature (cahier §B.3)

| # | Étape | Clé technique |
|---|---|---|
| 1 | Nouvelle candidature | `new` |
| 2 | Présélection | `preselected` |
| 3 | Évaluation | `assessment` |
| 4 | Entretien programmé | `interview_scheduled` |
| 5 | Entretien effectué | `interview_done` |
| 6 | Sélection finale | `final_selection` |
| 7 | Offre d'emploi | `offer` |
| 8 | Recruté | `hired` |
| 9 | Refusé / clôturée | `rejected`, `closed` |
| — | Retirée par le candidat | `withdrawn` |

Chaque transition est enregistrée (`application_status_histories`). Seule l'entreprise fait avancer le pipeline ; le candidat peut uniquement retirer sa candidature.

### 5.2 Types de contrat (cahier §B.1)

`cdi`, `cdd`, `professional_internship`, `academic_internship`, `apprenticeship`, `temporary`, `remote`, `part_time`, `full_time`.
(Remarque : télétravail et temps partiel/plein sont des modalités ; à modéliser comme champs séparés `workplace_type` et `work_schedule`.)

### 5.3 GPS et géolocalisation (Module H) — fait partie du projet dès la Phase 1

**Phase 1 (Emploi) :**
- Géolocalisation des offres et des entreprises (latitude/longitude + commune + quartier).
- Référentiel **provinces → villes → communes → quartiers de toute la RDC** en base (localité libre pour les lieux non listés).
- Recherche par commune, par quartier et **par rayon** (distance calculée côté serveur, MySQL spatial).
- Carte des offres et des entreprises.
- Distance et temps de trajet estimé entre le candidat et l'offre.
- Lieu et itinéraire de l'entretien ; cohérence GPS facultative au check-in QR.
- Saisie manuelle du quartier si le GPS est indisponible.

**Phase 2 (Formation) :** localisation des centres de formation, présence en formation.
**Phase 3 (Marketplace) :** itinéraires vers les missions, pointage de mission, historique GPS pour les litiges lorsque sa collecte est légitime.
**Phase 5 :** trafic en temps réel, alertes de départ, zones difficiles d'accès.

Règles : position demandée uniquement quand une fonction en a besoin, avec consentement ; **aucun suivi permanent** ; durée de conservation définie ; précision réduite à l'affichage public (quartier, pas l'adresse exacte d'un particulier). Fournisseur cartographique à choisir (OpenStreetMap/Leaflet par défaut pour le coût, Google Maps si le trafic est nécessaire).

### 5.4 Intelligence artificielle — transversale à tous les modules

Architecture : un domaine `AI` dans Laravel avec une **interface indépendante du fournisseur** (on peut changer de modèle sans toucher aux modules), appels en file d'attente, journal des requêtes, plafond de coût, cache. Fournisseur à choisir.

| Fonctionnalité | Module | Phase |
|---|---|---|
| Assistant de rédaction d'offres d'emploi | B | 1 |
| Extraction automatique d'un CV (pré-remplissage du profil) | A / E | 1 |
| Correspondance candidat ↔ offre **avec explication des critères** | B / §4.1 | 1 |
| Suggestions d'offres pour le candidat, de candidats pour le recruteur | B | 1 |
| Aide à la modération : offres frauduleuses, faux profils, contenus abusifs | L | 1 |
| Résumé de candidature et aide au compte rendu d'entretien | B | 1 |
| Recommandation de formations selon les objectifs et compétences manquantes | D | 2 |
| Génération de quiz et aide à la création de cours | D | 2 |
| Correspondance mission ↔ prestataire, aide à la rédaction de devis | C | 3 |
| Détection d'avis faux ou achetés | F | 3 |
| CV intelligent adapté à une offre, analyse des compétences | E | 4 |
| Assistant de support (FAQ, aide utilisateur), en français puis lingala | §4.5 | 4 |
| Analyse RH et rapports intelligents | K | 5 |

Règles IA :
- **L'humain décide.** L'IA suggère ; aucun refus ni exclusion automatique d'un candidat, aucune sanction automatique.
- Toute correspondance affiche ses critères (compétences, expérience, distance, disponibilité).
- Consentement explicite avant d'envoyer un CV ou des données personnelles à un fournisseur d'IA ; données minimales ; pas de données sensibles inutiles.
- Le contenu généré par l'IA est signalé comme tel et modifiable avant publication.
- Les fonctionnalités restent utilisables si le service d'IA est indisponible.

---

## 6. Règles non négociables

1. Un module à la fois ; ne pas développer tous les modules en parallèle.
2. Aucun paiement avant validation du partenaire et du cadre juridique. Le mot « séquestre » n'est pas utilisé commercialement tant que le montage n'est pas validé.
3. Jamais de `.env`, mot de passe, clé API ou secret dans Git.
4. Tests obligatoires pour les opérations critiques (auth, permissions, isolation entre organisations, candidatures, QR).
5. Journal d'audit pour toute action administrative sensible.
6. Aucune exclusion automatique d'un candidat sur un score opaque.
7. Aucune attestation EDL présentée comme un diplôme d'État.
8. Localisation : jamais de suivi permanent ; consentement et durée de conservation définis.
9. Interface en français d'abord, prête pour le lingala et l'anglais ; légère, utilisable sur Android modeste et connexion faible.

### Definition of Done
Besoin défini · règles d'accès vérifiées côté Laravel · validations · erreurs gérées · tests passants · fonctionne sur mobile et ordinateur · données privées protégées · documentation à jour · commit Git.

Une page visuellement terminée n'est pas une fonctionnalité terminée.

### Cycle d'une fonctionnalité
Besoin → règles métier → données → migrations → modèles → validations → services → contrôleurs API → tests → doc OpenAPI → branchement Next.js → test du parcours complet → commit.

---

## 7. État actuel (3 décembre 2026)

| Élément | État |
|---|---|
| `apps/web` | Existe. Next.js 16 avec écrans d'aperçu (public, auth, candidat, recruteur, admin) sur **données fictives** (`lib/*-demo.ts`). Client API dans `lib/api/`. Audits dans `apps/web/docs/`. |
| `apps/api` | Socle en place : `/api/v1`, format JSON commun (`docs/API.md`), table `users` EDL (EDL-ID, téléphone E.164, niveaux de confiance), rôles et permissions, référentiel géographique de toute la RDC (26 provinces, 34 villes + 7 cités, 139 communes, 365 quartiers officiels de Kinshasa, administrable — `docs/GEOGRAPHIE.md`), journal d'audit, traductions françaises, tests. **Module A1** écrit : inscription téléphone/e-mail + OTP, vérification, connexion mot de passe ou code, mot de passe oublié, appareils connectés, déconnexion à distance, historique des connexions. **Module A2** écrit : double authentification (obligatoire pour l'équipe EDL), ajout et changement vérifiés de l'e-mail et du téléphone, consentements historisés, profil personnel et professionnel (localisation commune/quartier/GPS, compétences, expériences, études, photo, visibilité par groupe, profil public). **Interrupteurs** écrits : 31 fonctionnalités (off / pilote / on), comptes pilotes, journal d'audit, commande `php artisan features`. **Organisations** écrites : entreprises et organismes de formation, membres et rôles, invitations, justificatifs privés, vérification à deux niveaux (immatriculée / activité), annuaire public, suspension. **EDL Jobs (partie 1)** écrit : offres (tous les champs du §B.1, USD/CDF, questions), recherche par filtres, commune et rayon GPS, offres sauvegardées, CV privés, candidatures, pipeline en 9 étapes historisé, Kanban, modération. **Entretiens** écrits : créneaux, confirmation, report, annulation, check-in QR signé (2 min), compte rendu et évaluation, rappels 24 h et 2 h. **Notifications** écrites : cloche dans l'application, lu/non lu, préférences e-mail/SMS par catégorie, branchées sur candidatures, entretiens, invitations et vérifications. **Back-office** écrit : tableau de bord des indicateurs, recherche et fiche utilisateur, suspension avec révocation des jetons, réactivation, rôles de l'équipe, signalements (utilisateurs → modération), consultation du journal d'audit. **Le backend du MVP Emploi est complet.** Ajouts : changement de mot de passe connecté, filtre En cours/Terminées des candidatures. **Frontend branché** (§7 bis) : candidat, recruteur, administration. **IA Phase 1** écrite : correspondance expliquée, suggestions (offres et candidats), assistant de rédaction d'offre, lecture de CV, résumé de candidature, aide à la modération ; fournisseur interchangeable (`config/ai.php` : Anthropic, OpenAI, Gemini, Grok, avec fournisseur de secours — `docs/IA_FOURNISSEURS.md`). **Carte des offres** (OpenStreetMap). **Module D Formations** écrit (`docs/FORMATIONS.md`) : catalogue, cours en ligne (texte, vidéo par lien, documents privés, quiz et examen final), séances en présentiel ou classe virtuelle, inscriptions avec places, règlement confirmé par l'organisme (pas de paiement en ligne avant le module Finances), présence par QR, trois attestations vérifiables et révocables, avis, favoris, formations internes avec échéances, recommandations selon les compétences manquantes, quiz proposés par l'IA, modération. **Module C Services** écrit (`docs/SERVICES.md`) : profils de prestataires (domaines, zone, tarif indicatif, réalisations, réputation), missions de particuliers ou d'organisations (publiques ou sur invitation, adresse précise privée), devis comparables avec jalons, contrat numérique signé par les deux parties (empreinte SHA-256 du texte), livraisons et corrections motivées, règlements déclarés par le client et confirmés par le prestataire (aucun argent ne transite), pointage sur place par QR, messagerie servant de preuve, litiges avec médiation de l'équipe, avis croisés, correspondance mission ↔ prestataire expliquée, assistants IA (mission, devis), modération. **Ensuite** : fournisseur SMS à choisir, quartiers officiels des autres villes au fil de leur obtention, puis Module E (Passeport professionnel). Décision : tous les modules sont construits avant la mise en ligne et l'application Flutter. Base MySQL InnoDB `edl_work`, tests sur `edl_work_test`. |
| `apps/mobile` | Plus tard. |
| Base de données | MySQL via WampServer, pas encore créée. |
| Dépôt Git racine | À initialiser. |

Écarts connus côté web à corriger quand l'API existera (voir `apps/web/docs/EDL_MVP_GAP_ANALYSIS.md`) :
- `RegisterInput` limité à email + mot de passe + un seul type de compte → doit accepter téléphone ou email, OTP, plusieurs profils.
- `ApplicationStatus` à 7 valeurs → à aligner sur les 9 étapes du §5.1.
- `Job` sans devise, niveau d'études ni tous les types de contrat.
- `Interview` sans créneaux, confirmation, compte rendu ni évaluation.

---

## 7 bis. Frontend `apps/web` (réalisé)

**Une seule application** avec toutes ses fonctionnalités (emplois, formations, services, identité, entreprises) : un compte, une barre de navigation, une cloche, un espace personnel. Pas de notion de « produits ». Design de la maquette d'origine conservé ; thème clair et sombre. Le mot « EDL » n'apparaît que dans le logo.

```text
app/
├── (site)/          accueil, emplois (+[slug]), entreprises (+[slug]), profils/[edlId], formations, services, identite, a-propos, tarifs, contact, legal/[doc]
├── (auth)/          connexion, inscription, verification, mot-de-passe-oublie
├── espace/          tableau de bord, profil (+modifier), notifications, emploi/{candidatures,sauvegardes,entretiens},
│                    parcours/{experiences,formation,competences,documents}, parametres (+securite),
│                    organisations/{nouvelle,invitations,[id]/{offres,candidatures,entretiens(+scanner),equipe,profil,verification}}
├── admin/           tableau de bord, utilisateurs, verifications, signalements, fonctionnalites, journal
└── bff/             relais serveur vers Laravel (jeton dans un cookie httpOnly)
```

Règles : une page = un `page.tsx` court ; un composant par fichier ; aucune donnée fictive ; URL en français ; `/storage/*` relayé vers Laravel (photos, logos). L'ancienne maquette est dans `apps/web/legacy/` (hors compilation). Détails : `apps/web/README.md`.

---

## 8. Journal des décisions

| Date | Décision |
|---|---|
| 2026-12-03 | Base de données : **MySQL** (remplace MariaDB du cahier et PostgreSQL du plan directeur). |
| 2026-12-03 | Le **cahier des charges v2.0** est la référence pour toutes les fonctionnalités et le phasage. |
| 2026-12-03 | Libellés des acteurs repris du cahier (ex. **Prestataire**) ; clés techniques en anglais dans le code. |
| 2026-12-03 | Pipeline de candidature à 9 étapes conformément au §B.3. |
| 2026-12-03 | Monorepo `edl-work` : `apps/api`, `apps/web`, `apps/mobile`, `docs/`. |
| 2026-12-03 | **GPS** intégré au projet dès la Phase 1 (§5.3). |
| 2026-12-03 | Refonte de `apps/web` sur le modèle d'online-sales-platform, faite lors du branchement sur l'API du module A (§7 bis). |
| 2026-12-03 | Authentification : jetons Sanctum pour web et mobile ; côté web, jeton gardé dans un cookie httpOnly par la couche serveur Next.js (BFF), pas d'appel direct du navigateur vers Laravel. |
| 2026-12-03 | Moteur MySQL forcé en **InnoDB** (transactions, clés étrangères). |
| 2026-12-04 | Interrupteurs à trois états (off, pilote, on), sur le modèle d'AStore, avec comptes pilotes pour ouvrir une fonctionnalité à quelques utilisateurs avant tout le monde. |
| 2026-12-03 | **IA** intégrée de façon transversale, dès la Phase 1 (§5.4), humain toujours décideur. |
| 2026-12-05 | L'application couvre **toute la RDC** dès maintenant : ville, puis commune et quartier selon les listes disponibles, localité libre sinon ; référentiel complété depuis l'administration. IA de test via Gemini (AI Studio) et Grok, avec données fictives uniquement tant que l'offre est gratuite. |
| 2026-12-05 | Formations : l'organisme confirme lui-même les règlements reçus tant que le module Finances n'existe pas ; attestations délivrées par l'organisme (participation, fin de formation, réussite), jamais présentées comme diplômes d'État. |
| 2026-12-05 | Un compte qui recrute pour une organisation ne cherche pas d'emploi (confidentialité, conflits d'intérêts) ; personne ne postule chez sa propre organisation ; « propriétaire » = gestionnaire du compte de l'organisation, transférable. Espace formateur « Enseignement ». |
| 2026-12-05 | Services (module C) : la plateforme n'encaisse rien tant que le module Finances n'existe pas ; le client déclare chaque règlement, le prestataire le confirme. La médiation rend une décision écrite (recommandation), sans déplacer d'argent ni empêcher un recours en justice. L'adresse précise d'une mission n'est communiquée qu'au prestataire retenu, après les deux signatures. |
