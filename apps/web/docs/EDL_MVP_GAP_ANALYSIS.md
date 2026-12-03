# EDL Work — Écarts MVP selon le cahier v2.0

## Mise à jour frontend

Depuis cet état des lieux, des écrans d’aperçu ont été ajoutés pour l’onboarding, la récupération et vérification du compte, la candidature, le profil, les notifications et paramètres candidat, ainsi que le check-in d’entretien. Ils ne transmettent ni ne conservent de données, et aucun QR n’est généré ou validé. Les autres écarts métier et exigences de backend ci-dessous restent ouverts.

## Verdict et méthode

La phase 1 officielle est définie au §8 ; ses exigences sont précisées aux §§2, 3.A–B, 3.G, 3.I et 3.L. Les écrans existants sont majoritairement des aperçus : aucun parcours métier Laravel complet n'est démontré. Le MVP **n'est pas démontré conforme ni utilisable de bout en bout**. Aucun dépôt Laravel, base, application Flutter ou matériel n'a été inspecté ; l'état externe reste inconnu. Les statuts et preuves détaillées figurent dans `EDL_REQUIREMENTS_TRACEABILITY.md`.

| Exigence MVP | État et preuve | Écart / dépendance | Priorité recommandée |
|---|---|---|---|
| EDL-ID unique interservices, confiance progressive et consentements (§2.3, A.1) | NOT STARTED ; `lib/api/auth-types.ts` expose un `id` opaque, pas un EDL-ID identifié | Création unique, cycle de vie, preuves, visibilité et consentements ; modèle identité | P0 |
| Inscription email ou téléphone, OTP, CGU, rôles, détection doublons (§A.1) | UI ONLY `auth-page.tsx` ; API CONTRACT DOCUMENTED `authentication-api-contract.md` limité à email/mot de passe et un type de compte | OTP SMS/canal compatible, contrôle doublons, sélection multiprofil et contrat à valider | P0 |
| Auth, MFA, appareils, historique, récupération, sessions et déconnexion à distance (§2.3, §6.2) | UI ONLY ; API CONTRACT DOCUMENTED partiel `lib/api/auth.ts` | OTP, MFA, appareils/sessions individuels, historique et mobile ; Sanctum/backend et fournisseur OTP | P0 |
| Profils personnels et professionnels, données sensibles visibles selon autorisation (§A.2–A.3) | UI ONLY / MOCK DATA `candidate-pages.tsx` | Profil réel, documents, expériences, compétences et contrôle de visibilité ; auth | P1 |
| Entreprises, informations légales, contacts, effectif, départements, documents et vérification adaptée (§A.4) | UI ONLY / MOCK DATA `recruiter-pages.tsx` ; contrat partiel | CRUD, justificatifs, appartenance, vérification et isolation ; auth/stockage | P1 |
| Offres, types, études, exigences, localisation, rémunération et devise (§B.1) | UI ONLY / FRONTEND INTERACTION ONLY / MOCK DATA `recruiter-job-form.tsx` ; contrat partiel | Catégories et champs manquants ; publication persistante, modération, recherche | P1 |
| Candidatures, CV, lettre, questions/tests, suivi, retrait et notifications (§B.2) | UI ONLY / MOCK DATA `candidate-pages.tsx` ; contrat recruteur seulement | API candidat, documents protégés et persistance ; offres/profil | P1 |
| Kanban neuf étapes, évaluation, entretien effectué, sélection finale, offre et recrutement (§B.3) | FRONTEND INTERACTION ONLY / MOCK DATA `recruiter-pages.tsx` ; `ApplicationStatus` incomplet | Modèle et transitions compatibles, historique et concurrence ; candidature | P1 |
| Entretiens, calendrier, choix de créneaux, confirmation, modification, vidéo, rappels, compte rendu et évaluation (§B.4) | UI ONLY / MOCK DATA `recruiter-preview-forms.tsx` ; C CRUD partiel | Endpoints, planification et notifications réelles ; pipeline | P1 |
| QR check-in entretien (§B.4, §8) | NOT STARTED : aucun générateur, scanner ni validation repérés | Émission et consommation serveur sécurisées, contrôle horaire, anti-rejeu et audit ; dépend auth/entretiens ; proposition `EDL_QR_NFC_IMPLEMENTATION_STATUS.md` | P1 |
| Notifications et préférences (§I.2) | UI ONLY recruteur ; candidat indisponible `candidate-route.tsx` | Événements, livraison, préférences et sécurité ; auth/entretiens ; déterminer les canaux phase 1 | P1 |
| Administration de base, modération, signalements et audit (§L) | UI ONLY / MOCK DATA `admin-route.tsx`, `admin-demo.ts` | Accès sécurisé, traitement et journal serveur ; auth/permissions | P1 |
| Rôles, permissions, multi-profils et isolation (§2.1–2.2, §6.1) | FRONTEND INTERACTION ONLY `admin-permissions.tsx` ; API CONTRACT DOCUMENTED `administrator-roles-permissions.md` | Contrôle serveur, périmètres société, modérateur/agents et protection des données réelles | P0 |

## Écarts de contrat majeurs

- `RegisterInput` impose email, mot de passe et un seul `account_type` ; le cahier demande email **ou téléphone**, OTP et multiprofils. Le flux mot de passe est une proposition partielle, pas un substitut aux exigences. Aucun contrat OTP/MFA opérationnel n'existe.
- `ApplicationStatus` (`new`, `under_review`, `shortlisted`, `interview`, `accepted`, `rejected`, `withdrawn`) ne représente pas fidèlement les neuf étapes officielles ; aucune correspondance ni migration n'est approuvée. `accepted` ne prouve pas l'embauche.
- `Job` ne définit ni devise CDF/USD, ni niveau d'études, ni toutes les catégories/conditions officielles. `Interview` ne couvre ni créneaux, ni confirmation, ni compte rendu, ni évaluation.
- Le cahier §5.3 exige MariaDB alors que l'instruction précédente nomme MySQL. Choix exact et version à confirmer avant toute conception/migration ; aucune base n'a été inspectée.

## Critères de sortie proposés

1. Identité, OTP, rôles et sessions validés avec Laravel, y compris accès intersociétés, statut suspendu et données sensibles.
2. Offre réelle recherchable, candidature complète, pipeline officiel et entretien persistants, avec notifications et administration autorisées.
3. QR entretien : émission, scan et validation serveur pour l'entretien autorisé, contrôle horaire, usage unique atomique, révocation, journal et tests. Le QR seul ne prouve pas l'identité physique.
4. Tests réels d'intégration, sécurité et accessibilité ; aucune donnée sensible dans les journaux. Les seuils de performance et le périmètre exact mobile restent à convenir.

Aucun de ces critères n'est aujourd'hui vérifié de bout en bout.
