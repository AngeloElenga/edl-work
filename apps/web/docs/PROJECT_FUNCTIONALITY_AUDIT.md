# EDL Work — Audit de couverture fonctionnelle

**Note de mise à jour :** cet audit décrit l’état antérieur à l’ajout des aperçus MVP : onboarding, récupération et vérification du compte, candidature, paramètres et notifications candidat, et check-in d’entretien. Ces nouveaux écrans ne sont pas connectés à Laravel et ne rendent aucune opération métier réelle ; les écarts fonctionnels et de sécurité ci-dessous restent à résoudre.

**Date : 2026-12-03. Portée :** état du dépôt Next.js examiné, spécification initiale « EDL WORK — MASTER FRONTEND GENERATION PROMPT » et demandes successives candidat, recruteur, administration, modération, signalements, audit et permissions. Aucun dépôt ou service Laravel/MySQL n’était disponible pour inspection ; on ne peut pas conclure à son existence ou à sa conformité. Les contrats sont des propositions, non une preuve de fonctionnement. Aucun backend supplémentaire n’est proposé.

## Méthode et classification

Inventaire des routes et composants, recherche d’appels API/QR/NFC, inspection des données `lib/*-demo.ts` et des actions, puis observation limitée sur navigateur à 390 × 844 : accueil, `/admin/permissions`, `/recruiter/jobs`, `/login`. `pnpm exec tsc --noEmit` a réussi ; deux tests de transport avec `fetch` simulé ont vérifié les URL, l’en-tête CSRF, la sérialisation et l’erreur 422 (`tests/api-contract.test.cjs`). Ils ne testent pas Laravel. Ce n’est pas un test exhaustif : aucun test d’intégration, de persistance, d’autorisation, de matériel NFC, ni aucun backend réel n’a été exécuté. Une route générique ou un bouton ne prouve pas la présence du métier.

Les catégories ci-dessous décrivent la **meilleure preuve par fonction**, pas des étapes cumulatives. Plusieurs catégories peuvent coexister lorsque l’écran, l’interaction et le contrat ont des niveaux différents :

- **NOT STARTED** : aucune implémentation de la fonction repérée. Un texte marketing ou une route générique ne suffit pas.
- **UI ONLY** : vue ou formulaire d’aperçu sans action métier réelle.
- **FRONTEND INTERACTION ONLY** : filtre, navigation ou état temporaire fonctionne dans l’interface sans opération métier persistante.
- **MOCK DATA** : contenu fictif séparé utilisé dans l’interface.
- **API CONTRACT DEFINED** : contrat/client proposé, non nécessairement exécuté ni conforme au backend.
- **API INTEGRATED** : écran réellement relié à une API. Aucun constat dans ce dépôt pour les modules ci-dessous.
- **FULLY FUNCTIONAL AND TESTED** : parcours de bout en bout, permissions et persistance vérifiés. Aucun constat dans ce dépôt.

## Couverture — EDL Core, public et authentification

| Fonction attendue | Statut | Évidence / manque |
|---|---|---|
| Design system, layout marketing, navigation, accueil | UI ONLY ; FRONTEND INTERACTION ONLY | `app/layout.tsx`, `app/globals.css`, `components/site-shell.tsx`, `home.tsx` : liens, menu, recherche. Pas d’audit complet d’accessibilité. |
| Site public : accueil, à propos, tarifs, contact | UI ONLY | `app/page.tsx`, `app/[...path]/page.tsx`, `public-pages.tsx` ; contact et tarifs sont des textes d’attente. |
| Recherche, détail et catalogue emplois | MOCK DATA ; FRONTEND INTERACTION ONLY | `public-pages.tsx`, `lib/demo.ts` : filtre titre/ville et détail d’exemples ; candidature désactivée, aucune offre réelle. |
| Connexion, inscription, mot de passe oublié | UI ONLY ; API CONTRACT DEFINED | `auth-page.tsx` : champs et actions désactivés ; `docs/api/authentication-api-contract.md`, `lib/api/auth*.ts` : proposition non reliée. Aucune authentification réelle. |
| Reset password, vérification email, gestion de sessions | API CONTRACT DEFINED | Contrat et service seulement ; pages `/reset-password` et `/verify-email` non implémentées. Aucun mail ni session vérifiés. |
| Onboarding candidat, entreprise, prestataire, formateur | NOT STARTED | `/onboarding` n’a pas de branche dédiée ; étapes métier et persistance absentes. |
| Client HTTP, erreurs, CSRF | API CONTRACT DEFINED | `lib/api/client.ts`, `auth.ts` : transport proposé, initialisation explicite du cookie et en-tête XSRF ; non connecté aux écrans ni testé contre Laravel. Aucune politique CORS/session réelle démontrée. |
| Localisation française et internationalisation | UI ONLY | Texte français ; infrastructure et traductions anglaises non constatées. |
| Paiements, uploads, stockage, emails et transactions | NOT STARTED | Aucune intégration métier ou livraison vérifiée ; ne pas les simuler. |

## EDL Jobs — candidat et recruteur

| Fonction attendue | Statut | Évidence / manque |
|---|---|---|
| Dashboard candidat, profil, expériences, formation, compétences, CV | MOCK DATA ; UI ONLY | `candidate-route.tsx`, `candidate-pages.tsx`, `candidate-dashboard.tsx`, `lib/candidate-demo.ts` ; aucun profil utilisateur réel ni enregistrement. |
| Édition profil, documents, certifications, langues et portfolio | UI ONLY | Écrans/aperçus partiels ; pas de sauvegarde, upload ou gestion complète. Documents et profil nécessitent Laravel. |
| Historique, détail et filtre candidatures candidat | MOCK DATA ; FRONTEND INTERACTION ONLY | `candidate-pages.tsx` : filtre de statut et timeline fictive. Postuler et retirer ne sont pas opérationnels ; aucun contrat candidat détaillé. |
| Offres sauvegardées et entretiens candidat | MOCK DATA | Exemples statiques ; aucun favori, entretien ni notification personnelle chargé ou enregistré. |
| Notifications et paramètres candidat | UI ONLY | `CandidateRoute` affiche `Unavailable` ; aucune lecture ou modification. |
| Dashboard recruteur, statistiques, société | MOCK DATA ; UI ONLY ; API CONTRACT DEFINED | `recruiter-dashboard.tsx`, `recruiter-pages.tsx`, `lib/recruiter-demo.ts` ; formulaire société sans enregistrement ; contrat société et dashboard proposé. |
| Offres recruteur : liste, détail, création, édition, publication, archivage | MOCK DATA ; FRONTEND INTERACTION ONLY ; API CONTRACT DEFINED | `recruiter-jobs.tsx`, `recruiter-job-form.tsx` : navigation et étapes d’aperçu ; aucune mutation publiée ou persistée ; endpoints proposés. |
| Pipeline, profil candidat, CV, statut et notes | MOCK DATA ; FRONTEND INTERACTION ONLY ; API CONTRACT DEFINED | `recruiter-pages.tsx`, `recruiter-preview-forms.tsx` : filtres/choix temporaires ; pas de lecture de vrai CV ni note persistée ; contrats proposés. |
| Planification d’entretien | UI ONLY ; API CONTRACT DEFINED | Formulaire sans envoi ni sauvegarde ; idempotence proposée uniquement dans le contrat. |
| Équipe et invitations | MOCK DATA ; FRONTEND INTERACTION ONLY ; API CONTRACT DEFINED | `recruiter-account-pages.tsx`, `recruiter-preview-forms.tsx` : formulaires inactifs. Le sélecteur de démonstration utilise encore `admin`, ancien vocabulaire ; migration vers `recruitment_manager` nécessaire avant branchement. |
| Notifications, préférences et compte recruteur | UI ONLY ; FRONTEND INTERACTION ONLY ; API CONTRACT DEFINED | Choix temporaires, sauvegarde désactivée ; affichage compte démo a un nom complet/email alors que le nouveau contrat modifie prénom/nom/téléphone seulement. Adapter l’interface lors du branchement. |

## EDL Skills, Services et Identity

| Fonction attendue | Statut | Évidence / manque |
|---|---|---|
| Présentation et exemples de formations | MOCK DATA ; UI ONLY | `public-pages.tsx`, `lib/demo.ts` : aperçu sur `/skills`, pas de catalogue réel. |
| Catalogue détaillé, recherche, catégories, formateurs, cours | NOT STARTED | Les sous-chemins `/skills/*` tombent sur la même page générique `DiscoverPage`, pas sur des pages métier distinctes. |
| Espaces apprenant/formateur, leçons, progression, certificat, gains | NOT STARTED | Pas de branche `/learner` ni `/trainer` dans `app/[...path]/page.tsx` ; aucun LMS. |
| Présentation des services | UI ONLY | `/services` affiche `DiscoverPage`, sans marketplace réelle. |
| Catégories, fiches services/prestataires, portfolios, demandes, devis, suivi, avis | NOT STARTED | Pas de véritables pages `/providers`, `/provider`, `/client` ou sous-pages métier de services. Aucun avis authentifié ni transaction. |
| Présentation identité professionnelle | UI ONLY | `/identity` est une page de présentation ; le profil candidat fictif n’est pas une identité professionnelle vérifiée ou publique. |
| Profil public, partage, documents, paramètres et vérification d’identité | NOT STARTED | Aucun modèle, workflow, endpoint, badge réel ou preuve d’identité. Les sous-chemins `/identity/*` affichent la même page marketing générique. |

## Administration, organisations et sécurité

| Fonction attendue | Statut | Évidence / manque |
|---|---|---|
| Dashboard et listes utilisateurs/organisations/candidatures/formations/services/catégories | MOCK DATA ; FRONTEND INTERACTION ONLY | `admin-route.tsx`, `lib/admin-demo.ts` : données fictives, recherche locale ; pas de gestion réelle ni CRUD. |
| Modération d’offres | MOCK DATA ; FRONTEND INTERACTION ONLY | `admin-job-moderation.tsx`, `admin-moderation-preview.tsx` : listes et choix temporaires ; décisions non enregistrées. |
| Signalements | MOCK DATA ; FRONTEND INTERACTION ONLY | `admin-reports.tsx`, `admin-report-preview.tsx` : consultation et simulation, traitement désactivé. |
| Journal d’audit | MOCK DATA ; FRONTEND INTERACTION ONLY | `admin-audit.tsx` : exemples, recherche/filtre et détail ; aucun événement serveur ni piste probante. |
| Rôles, matrice, attribution | MOCK DATA ; FRONTEND INTERACTION ONLY ; API CONTRACT DEFINED | `admin-permissions.tsx`, `admin-permissions-demo.ts` : cases et sélection locales non conservées ; `docs/api/administrator-roles-permissions.md` est une spécification, pas une API d’administration opérationnelle. Le groupe historique `recruitment.manage` n’est pas une permission serveur. |
| Utilisateurs et sociétés réels, rôles personnalisables, paramètres plateforme | NOT STARTED | Aucune persistance, API d’administration ou gestion des adhésions mise en œuvre ici. |
| Guards, permissions effectives et isolation des données | NOT STARTED | `canViewAdminSection` utilise une liste fictive, pas une session ; les espaces `/admin`, `/candidate`, `/recruiter` sont des aperçus accessibles sans authentification. Ne jamais y afficher de vraies données avant contrôle serveur et tests. |
| Sécurité CSRF/session, conformité CORS, audit et rate limiting serveur | API CONTRACT DEFINED | Garanties spécifiées mais non vérifiées ; pas de backend inspectable. |

## QR Code — vérification explicite

Recherche dans le code source et les dépendances des termes QR, `qrcode`, `BarcodeDetector`, caméra et scan : aucune implémentation repérée. Statut de chacune des fonctions suivantes : **NOT STARTED** : génération unique ; association à une identité professionnelle ; résolution vers un profil public ; scan et vérification ; révocation/expiration et sécurité. Une future URL publique ne doit exposer que les champs consentis ; les identifiants doivent être opaques, révocables, validés et limités en débit côté Laravel. Un QR seul ne prouve jamais qu’une personne est vérifiée.

## NFC — vérification explicite

Recherche `NFC`, `NDEFReader` et dépendances pertinentes : aucune implémentation repérée. Statut de chaque fonction : **NOT STARTED** : association carte-identité ; lecture compatible ; vérification d’identité sécurisée ; révocation d’une carte perdue ou compromise. Aucun comportement matériel n’est simulé. La compatibilité NFC dépend du navigateur, de l’appareil, de HTTPS et des permissions ; définir un parcours alternatif et tester sur matériel réel. Un UID de carte ou un simple tag copiable ne constitue pas une preuve cryptographique d’identité.

## Responsivité : preuve et limites

Des points de rupture Tailwind, menus mobiles et cartes sont présents dans les shells et pages ; la matrice administrateur utilise un conteneur à défilement horizontal (`admin-permissions.tsx`) plutôt qu’une mise en page en cartes. Observation locale navigateur à **390 × 844**, mode clair : accueil affiché ; `/recruiter/jobs` et `/login` ont une largeur de document de 390 px ; `/admin/permissions` indique qu’il faut faire défiler la matrice. Le formulaire de connexion observé est désactivé. Ces vérifications ponctuelles ne certifient ni l’absence de débordement sur toutes les pages, ni l’utilisation au clavier/lecteur d’écran, ni le comportement tablette, desktop, zoom ou appareil réel. Le test d’interaction de tous les menus, tableaux et formulaires reste à faire.

## Dépendances techniques et priorités

1. **P0 — sécurité avant données réelles :** convenir avec l’équipe Laravel de Sanctum, domaine compatible, CORS/CSRF, sessions, protection serveur des routes, appartenance et permissions granulaires ; implémenter et tester récupération/vérification email et cycle de vie des comptes.
2. **P0 — contrats et données :** valider les deux contrats proposés et la matrice ; harmoniser modèles UI (`admin` équipe, nom de compte, `full_time`), migrations éventuelles, tests de contrat automatisés, pagination/erreurs, état concurrent et idempotence. Développer Laravel/MySQL séparément.
3. **P1 — EDL Jobs :** intégrer réellement profils candidat/entreprise, publication/modération, candidatures, documents protégés et entretiens ; tests de bout en bout, isolation inter-entreprise, audit et cycle de notifications.
4. **P1 — administration :** API d’administration et audit serveur, contrôle des rôles et dernier manager, modération, signalements, gestion utilisateurs/organisations.
5. **P1 — QR de check-in d’entretien :** fonction MVP distincte, non commencée ; voir `EDL_QR_NFC_IMPLEMENTATION_STATUS.md` pour la proposition et ses prérequis Laravel. **Phases ultérieures — certificat, EDL Pass et NFC :** consentement, identité publique minimale, preuves vérifiées, révocation, protection des données et tests matériels ; ne pas assimiler possession d’un QR/tag à une vérification.
6. **P2 — Skills et Services :** contrats et parcours catalogue, profils, demandes, progression et certificats selon priorités produit ; aucun paiement avant sécurité et intégration appropriées.
7. **Transversal :** couverture mobile/tablette/desktop, accessibilité clavier et lecteurs d’écran, tests automatisés, gestion d’erreurs, confidentialité/conservation, observabilité et revue sécurité avant production.
