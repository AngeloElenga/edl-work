# EDL Work — Traçabilité au cahier des charges v2.0

## Mise à jour frontend

La matrice ci-dessous est un état des lieux antérieur aux nouveaux écrans d’aperçu MVP : onboarding, récupération et vérification du compte, candidature, profil, notifications et paramètres candidat, et check-in d’entretien. Ces écrans ne sont pas intégrés au backend ; les écarts fonctionnels et de sécurité restent ouverts.

## Référence et méthode

Référence : « CAHIER DES CHARGES FONCTIONNEL ET TECHNIQUE — ELECTRONIC DIGITAL LAB — PLATEFORME PROFESSIONNELLE INTÉGRÉE », version 2.0, sections 1 à 12, transmis par le demandeur. Les références ci-dessous renvoient à ses sections ; les sous-exigences proches sont regroupées sans prétendre que les propositions techniques ont été approuvées. La phase indiquée est celle explicitement citée en §8 ; `T` signifie transversal ou phase non explicitement attribuée. Les priorités P0/P1/P2/P3 sont recommandées, pas un classement officiel.

Périmètre de preuve : dépôt frontend Next.js, `app/`, `components/`, `lib/`, dépendances, tests et contrats locaux. Aucun dépôt Laravel, base, app Flutter, service externe, infrastructure ni matériel n'a été inspecté ; « non constaté » concerne exclusivement ce périmètre. Le cahier §5.3 et §5.6 prescrit **MariaDB**, alors que l'instruction précédente imposait **MySQL** : décisions incompatibles à arbitrer avec l'équipe, sans migration ni présomption d'équivalence parfaite.

Statuts autorisés : **NOT STARTED** aucune mise en œuvre repérée ici ; **UI ONLY** affichage seul ; **FRONTEND INTERACTION ONLY** interaction locale ; **MOCK DATA** données fictives ; **API CONTRACT DOCUMENTED** proposition, sans preuve backend ; **API INTEGRATED** écran relié à une API ; **FUNCTIONALLY IMPLEMENTED** métier démontré ; **TESTED** uniquement dans le périmètre de test précisé. Plusieurs statuts peuvent coexister. N = NOT STARTED, U = UI ONLY, F = FRONTEND INTERACTION ONLY, M = MOCK DATA, C = API CONTRACT DOCUMENTED. Les lignes N ont pour preuve négative l'inventaire des routes `app/[...path]/page.tsx`, composants et services `lib/api/`, et l'absence du backend dans ce dépôt ; elles n'affirment rien sur d'autres dépôts. Les dépendances et priorités sont des recommandations.

## Sections 1 et 2 — Vision, acteurs et identité

| Référence / exigence | Phase | État et éléments vérifiés | Écart, dépendance ; priorité |
|---|---|---|---|
| §1.1–1.3 Vision : emploi, formation, missions, identité et revenus | T | U `home.tsx`, `public-pages.tsx` ; fonctionnalités métier ci-dessous | Ne pas assimiler présentation commerciale et produit ; dépend tous modules ; P1–P3. |
| §2.1 Acteurs candidat, apprenant, prestataire, formateur, entreprise, organisme, admin, modérateur, agent de vérification et agent financier | T | U `auth-page.tsx` ; C `auth-types.ts` couvre seulement certains rôles | Référentiel complet, scopes et missions métier ; auth/permissions ; P0. |
| §2.2 Multiprofils, paramètres et activités propres | 1/T | C `auth-types.ts` prévoit `roles[]` mais `RegisterInput` un seul `account_type` ; U `auth-page.tsx` | Activer plusieurs profils pour un compte, gérer changement et permissions ; EDL-ID/auth ; P0. |
| §2.3 Identifiant unique interservices, confiance progressive, vérification et consentement | 1 | N pour EDL-ID ; `AuthUser.id` opaque n'est pas un EDL-ID prouvé ; C auth | Création unique, niveaux, justificatifs, autorisations, consentements ; modèle identité Laravel ; P0. |
| §2.3 téléphone/email et OTP, MFA, appareils, connexions, récupération et sessions | 1/T | U auth ; C `auth.ts` prévoit mot de passe/email et une révocation des autres sessions ; pas OTP/MFA/appareils | Contrats manquants §A.1/§6.2, fournisseur OTP, identité et sessions ; P0. |

## Section 3 — Modules fonctionnels A à L

| Référence / exigence | Phase | État et éléments vérifiés | Écart, dépendance ; priorité |
|---|---|---|---|
| A.1 inscription téléphone ou email, OTP, CGU, rôles, EDL-ID, détection doublons | 1 | U `auth-page.tsx` ; C `authentication-api-contract.md` : email/mot de passe uniquement | Modèles multirôles, OTP et prévention doublons ; auth/identité ; P0. |
| A.2 profil personnel : identité, photo, naissance si nécessaire, coordonnées, commune/quartier, localisation, présentation, langues et disponibilité | 1 | U/M `candidate-pages.tsx`, `candidate-demo.ts` | Champs, confidentialité, consentement et sauvegarde ; auth ; P1. |
| A.2–A.3 compétences, expériences, diplômes, certificats, formations, portfolio, références, preuves, évaluations, recommandations et prestations | 1/T | U/M `candidate-pages.tsx` ; N pour validation et preuves réelles | Profils et fichiers protégés, preuves et visibilité ; stockage et consentement ; P1/P3. |
| A.4 entreprise : données légales/commerciales, logo, secteur, adresse/GPS, contacts, justificatifs, effectif, départements, historique, avis et vérification adaptée | 1/T | U/M `recruiter-pages.tsx` ; C `recruiter-types.ts` ne couvre qu'un sous-ensemble | Profil vérifié sans fausse qualification juridique ; appartenance et documents ; P1. |
| B.1 offres, catégories de contrat, horaires/modes, études, expérience, compétences, rémunération USD/CDF, lieu, date, postes et conditions | 1 | U/F/M `recruiter-job-form.tsx`, `public-pages.tsx` ; C `recruiter-types.ts` | Statuts contractuels incomplets, devise, études et conditions manquantes ; modération/API ; P1. |
| B.2 candidature, CV, lettre, questions, tests, suivi, retrait, notifications | 1/T | U/M `candidate-pages.tsx` ; C recruteur seulement | API candidat, dépôt sécurisé et historique ; dépend offres/profils ; P1. |
| B.3 Kanban 9 étapes, de nouvelle candidature à recruté/refus/clôture | 1 | U/F/M `recruiter-pages.tsx` ; C `ApplicationStatus` ne contient pas les neuf étapes | Modèle d'étapes, transitions et migration approuvés ; dépend candidature ; P1. |
| B.4 calendrier, créneaux, confirmation/modification, présentiel/vidéo, rappels, QR, compte rendu, évaluation, historique | 1 | U/M `recruiter-preview-forms.tsx`, `candidate-pages.tsx` ; C `Interview` partiel ; QR N | API entretiens/check-in, notifications et autorisations ; P1. |
| B.5 décision d'embauche, proposition, documents, signature électronique, intégration, essai et évaluation | T | N ; la proposition de contrat de statut ne réalise pas ces actions | Partenaire de signature, documents et contraintes légales ; dépend recrutement ; P2. |
| C.1 catégories de prestations ; C.2 missions : catégorie, budget, rémunération, lieu, date, délai, pièces et urgence | 3 | U `public-pages.tsx` présente services ; N métier | Catalogue, profils prestataires et stockage ; P2. |
| C.3–C.4 devis comparables et contrat numérique : parties, prix, délais, jalons, paiement, réception, garantie, annulation, litige | 3 | N ; route `services` générique | Contrats et acceptation sécurisée ; dépend identité/missions ; P2. |
| C.5–C.6 statuts de mission, livrables, corrections, validation, refus motivé et litiges | 3 | N | Modèle transactionnel, documents et audit ; dépend contrats ; P2. |
| C.7 paiements initiaux/par étape, confirmation, libération, commission, remboursement et contestation | 3 | N | Partenaire autorisé et validation juridique ; « séquestre » seulement si montage validé ; P2. |
| D.1–D.3 catalogue et cours en ligne, ressources, exercices, quiz, progression, notes, favoris, vidéo adaptative, sous-titres et hors ligne contrôlé | 2 | U/M `public-pages.tsx`, `lib/demo.ts` ; N LMS | Catalogue, stockage/CDN, droits et progression ; P2. |
| D.4 présentiel : ateliers, lieu, calendrier, places, inscription/paiement, listes, présence, annulation, remboursement et évaluation | 2 | N | Paiements, présence et capacité transactionnelle ; P2. |
| D.5–D.7 visioconférence, tableau formateur, cours, revenus et évaluations/examens variés | 2 | N | Intégrations compatibles, publication, permissions et évaluation ; P2. |
| D.8 trois catégories d'attestation, ID, bénéficiaire, formation, émetteur, date, résultat, QR et statut de validité | 2 | N | Délivrance, vérification et révocation ; éviter prétention de reconnaissance d'État ; P2. |
| D.9 formations internes : espace privé, employés, parcours, échéances, résultats et rapports | T | N | Entreprise, contrôle de périmètre et LMS ; P3. |
| E.1 passeport, compétences et preuves : diplôme, formation, examen, mission, expérience confirmée | 4 | U `public-pages.tsx` pour identité ; N pour preuves | Modèle de provenance, validation et consentement ; P3. |
| E.2–E.3 CV adaptés, PDF/lien contrôlé et portfolio multimédia | 4 | U/M profil candidat ; N pour génération/export et partage réel | Documents, contrôle de visibilité et stockage ; P3. |
| F / F.1 suivre, publications, projets, réactions, opportunités, recommandations, réputation vérifiable, lutte faux avis et contestation | T | N réseau ; présentation marketing ne constitue pas réseau | Identité, modération, événements vérifiables et recours ; P3. |
| G.1 QR dynamique : périodicité, signature serveur, courte expiration, anti-rejeu, vérification utilisateur et journal | 4 | N ; aucun package ou service QR détecté dans `package.json`, `lib/api/` | Émission signée Laravel, état serveur, lecteurs et tests ; P3. |
| G.2 NFC : carte personnalisée, identifiant technique sécurisé, association compte, révocation perte et réassociation | 4 | N ; aucun lecteur ou association constaté | Modèle de menace, matériel réel et validation serveur ; P3. |
| G.3–G.4 check-in entretien, mission, présence formation, identification et services ; anti-capture, jeton, horaires, GPS si nécessaire, anomalies et historique | 1/2/3/4 | N ; détail dans `EDL_QR_NFC_IMPLEMENTATION_STATUS.md` | Livrer QR entretien phase 1, présence QR phase 2 puis Pass/NFC phase 4 ; auth/consentement ; P1/P2/P3. |
| H / H.1 géolocalisation, commune/quartier/rayon, cartes, centres, itinéraires, temps, trafic, alertes, saisie manuelle, consentement et rétention | T / mobilité 5 | N géolocalisation métier ; recherche locale de lieu fictif `public-pages.tsx` | Cartographie et données routières, consentement limité ; P3 sauf besoin MVP validé. |
| I.1 conversations, documents, historique, signalement, blocage et archivage | T | N | Auth, stockage, modération et conservation ; P3. |
| I.2 push, email, SMS, WhatsApp autorisé, événements métier et préférences | 1/T | U/F `recruiter-account-pages.tsx`, candidat indisponible `candidate-route.tsx` ; C préférences partielles | Événements, livraison et consentement par canal ; P1 pour MVP, autres canaux selon phase validée. |
| J.1–J.3 Mobile Money/cartes, devises CDF/USD, taux/source/date, portefeuille, revenus, commissions, paiements, remboursements, retraits et soldes | 2/3 | N | Partenaire autorisé, système financier et précision monétaire ; P2. |
| J.4 double entrée, écritures équilibrées et immutabilité des transactions validées | 2/3 | N | Grand livre transactionnel et audit serveur ; P2. |
| J.5–J.6 webhooks, doublons, rapprochements, remboursements, preuves, décision motivée et recours | 2/3 | N | Signatures, idempotence, journal et prestataire ; P2. |
| K employés, départements, équipes, responsables, annuaire, sous-traitants, formation, compétences, documents, rapports et performances | 1 partiel / 5 | U/M équipe recruteur ; C invitations `recruiter-api-contract.md` ; N RH avancée | Société et appartenance puis RH ; P1/P3. |
| L.1 indicateurs utilisateurs, entreprises, offres, candidatures, missions, formations, finances et litiges | 1 partiel/T | M `admin-demo.ts`, `admin-route.tsx` | Agrégations autorisées sur données réelles ; P1/P3. |
| L.2–L.3 gestion utilisateurs, vérification, suspension, sanctions, modération, plaintes et contrôle de contenu | 1 | F/M `admin-job-moderation.tsx`, `admin-reports.tsx` | API admin, permissions, décisions auditées ; P1. |
| L.4–L.6 transactions, rapprochements, litiges avec preuves et journal sensible avant/après, auteur, objet et motif | T | F/M journal `admin-audit.tsx` ; N opérations et journal réels | Audit serveur et finance ; P1 audit, P2 finance. |

## Sections 4 à 7 — Transverse, architecture et gouvernance financière

| Référence / exigence | Phase | État / preuve | Écart, dépendance ; priorité |
|---|---|---|---|
| §4.1 matching explicable sans exclusion automatique par score opaque | 5 | N | Modèle, explicabilité, contrôle humain ; données et non-discrimination ; P3. |
| §4.2 tests de compétences et enrichissement passeport | 4 | N | Bibliothèque, évaluation et preuves ; P3. |
| §4.3 contrats/documents, PDF, versions, acceptation, pièces, expiration, archivage | T | N | Stockage sécurisé, droits et intégration légale ; P2. |
| §4.4 parrainage, suivi, récompenses conditionnelles et anti-fraude | T | N | Comptes et règles commerciales ; P3. |
| §4.5 aide, FAQ, contact, tickets et réclamations | T | U `public-pages.tsx` contact ; N traitement | Support, suivi et confidentialité ; P2. |
| §4.6 français, préparation lingala/anglais, faible consommation, reprise réseau, stockage temporaire autorisé, notifications, accessibilité, Android modestes | T | U français, responsive `globals.css` ; autres N ou non vérifiés | i18n, mesures de performance/accessibilité et politique de stockage temporaire ; P1. |
| §5.1–5.2 monolithe modulaire Laravel/PHP, Sanctum, Reverb, Redis, Scheduler et frontières de domaines | 0/T | C conventions auth/API ; aucun backend inspecté | Version et architecture backend à valider ; Redis cache/files uniquement ; P0. |
| §5.3 MariaDB, intégrité, index, ACID, migrations, archivage, stockage objet | 0/T | N dans dépôt frontend ; instruction préalable MySQL divergente | Arbitrer MariaDB/MySQL et vérifier compatibilité, choisir stockage backend ; P0. |
| §5.4 Flutter Android/iOS : auth, profils, recherche, candidature, mission, formation, messagerie, QR/NFC, notifications, paiement, hors-ligne limité | T | N dans ce dépôt ; aucun dépôt mobile inspecté | Vérifier dépôt mobile et priorités exactes de livraison ; P0 planification / P1–P3 exécution. |
| §5.5 portail Next.js/React/TS et espaces public, candidat, prestataire, apprenant, formateur, entreprise, admin | 0/T | U/F/M `app/[...path]/page.tsx` pour public/candidat/recruteur/admin ; autres espaces N | Écrans métier et connexion réelle ; P1/P2. |
| §5.6 Linux, Nginx, PHP-FPM, MariaDB, Redis, objet, CDN, TLS, déploiement et environnements | 0/T | Non vérifié : infrastructure non accessible | Validation d'exploitation, cohérence hébergement et environnement ; P0. |
| §5.7 API versionnée, auth, validation, pagination, filtres, JSON, erreurs, OpenAPI et rate limiting | 0 | C `docs/api/`, `lib/api/`; TESTED transport simulé uniquement `tests/api-contract.test.cjs` ; OpenAPI N | Implémentation Laravel et spécification OpenAPI vérifiées ; P0. |
| §6.1–6.2 HTTPS, chiffrement, hashage, protections, limitation, validation, permissions, SQL, CSRF, fichiers, OTP, MFA, sessions et déconnexion à distance | 0/T | C partiel auth ; garanties serveur non vérifiées | Modèle de menace, sessions, OTP et tests réels ; P0. |
| §6.3 vie privée, consentement, minimisation, conservation, consultation, rectification, suppression, visibilité et incidents | T | N métier ; C partiel auth | Gouvernance des données, procédures légales et contrôles ; P0. |
| §6.4 signatures webhooks, idempotence, fraude, journal, séparation des rôles, rapprochements et remboursements | 2/3 | N | Partenaire financier et validation sécurité ; P2. |
| §6.5 CGU, contrats, formateurs, remboursement, fiscalité, données, fonds et droit du travail | T | Non vérifié ; pas de preuve de validation juridique | Examen juridique préalable au lancement ; P0. |
| §7 sources de revenus, hypothèses indicatives, formules gratuit/pro/entreprise/organisme et gratuit utilisable | T | U `public-pages.tsx` tarifs ; N facturation | Valider modèles économiques et tarifs, ne pas traiter les chiffres comme définitifs ; P2. |

## Sections 8 à 12 — Phases, mesures, exploitation et vision

| Référence / exigence | Phase | État / preuve | Écart, dépendance ; priorité |
|---|---|---|---|
| §8 phase 0 architecture, maquettes, modèle, rôles, API, partenaires et environnements | 0 | U maquettes frontend ; C `docs/api/` | Validation et architecture/backend effectifs non prouvés ; P0. |
| §8 phase 1 EDL-ID, inscription/auth, profils, offres, candidature, pipeline, entretien, notifications, QR entretien et back-office | 1 | U/F/M ; C partiels ; QR N | Détail et critères `EDL_MVP_GAP_ANALYSIS.md` ; P0/P1. |
| §8 phase 2 catalogue, formateurs, cours, vidéos/docs, progression, quiz, **paiement des inscriptions**, présentiel, **présence QR**, attestations | 2 | U/M vitrine ; N métier | LMS, prestataire paiement, présence et certificat ; P2. |
| §8 phase 3 missions, devis, contrats, suivi, réception, paiement partenaire, commissions, litiges et évaluations | 3 | U vitrine ; N métier | Marketplace et finance autorisée ; P2. |
| §8 phase 4 passeport, CV, portfolio, tests, recommandations, badges, QR dynamique, NFC et vérification avancée | 4 | U identité ; N métier | Identité vérifiée, consentement, matériel ; P3. |
| §8 phase 5 matching, compétences, RH, trafic/mobilité, analytics, automatisations et expansion | 5 | N | Données fiables et intégrations ; P3. |
| §9 KPI recrutement, formation, sous-traitance, finance et qualité | T | M `admin-demo.ts` ; aucun calcul serveur vérifié | Définitions, agrégations, suivi et protection ; P2/P3. |
| §10 responsive, Android, réseau limité, évolutivité, pics, sauvegardes, monitoring, journaux, tests, documentation utilisateur/technique, restauration, compatibilité et accessibilité | T | U responsive ; test mobile ponctuel dans `PROJECT_FUNCTIONALITY_AUDIT.md` ; autres garanties non vérifiées | Tests réalistes, SLO/alertes, sauvegarde et restauration, support client ; P0/P1. |
| §11 propriété intellectuelle, maintenabilité, séparation, documentation, Git, tests, secrets, revue, environnements, traçabilité, sauvegardes et incidents | T | Git et documentation présents ; autres processus non vérifiés | Procédures, revue et validation sensibles/financières ; P0. |
| §12 services EDL-ID/Jobs/Skills/Services/Business/Pass/Pay partageant identité et sécurité | T | U marketing ; C identité/API partiels | Frontières de domaines, partage sécurisé ; ce sont des pistes commerciales, pas des produits prouvés ; P2/P3. |

## Verdict et preuves de tests

Le MVP n'est pas démontré conforme ou opérationnel. Les écrans restent essentiellement des aperçus, les données sont fictives, les services auth/recruteur sont des propositions non branchées (`components/` ne les importe pas), et aucune intégration API ni fonctionnalité métier de bout en bout n'est démontrée. `PROJECT_FUNCTIONALITY_AUDIT.md` rapporte un typecheck et deux tests de transport avec `fetch` simulé, ainsi qu'une observation mobile limitée ; aucun ne valide Laravel, les droits, la persistance, QR ou NFC. Vérifier chaque garantie hors dépôt avec les équipes concernées ; les tests, phases précises des fonctionnalités transversales et critères chiffrés restent à convenir.
