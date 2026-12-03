# EDL Work — Rôles et permissions administrateur

**Proposition à valider ; aucune autorisation réelle n’est appliquée par les écrans de démonstration.** Laravel doit calculer et vérifier chaque permission et l’appartenance à chaque requête. La base reste sous contrôle Laravel ; le choix MariaDB demandé par le cahier ou MySQL demandé précédemment est à arbitrer. Le cahier §2.1 prévoit aussi apprenant, organisme de formation, modérateur, agent de vérification et agent financier, absents de la matrice ci-dessous : leurs rôles et périmètres restent à définir avant déploiement. Les cases de `components/admin-permissions.tsx` sont temporaires, non persistées, et ne constituent ni sécurité ni preuve des permissions d’une personne.

## Modèle et périmètres

Rôles configurables : `super_admin`, `admin`, `recruitment_manager`, `recruiter`, `candidate`, `trainer`, `service_provider`. Un utilisateur peut avoir plusieurs rôles ; la résolution doit être faite par Laravel, pas par la SPA. Les rôles de recrutement sont attachés à une société ; un rôle dans une société n’accorde aucun droit dans une autre. Les rôles plateforme sont distincts. Les autorisations `*_own` restent limitées au titulaire ; aucune permission plateforme ne permet implicitement de lire les CV ou données d’une entreprise. Le super-administrateur n’a pas de bypass implicite des périmètres privés : un accès support exceptionnel doit faire l’objet d’une politique dédiée et auditée avant implémentation.

La société active est stockée en session et sélectionnée par `PATCH /auth/active-company` avec une appartenance active vérifiée à chaque requête. Aucun ID de ressource ni rôle fourni par le client n’est une preuve d’appartenance. Les comptes suspendus/désactivés sont bloqués et leurs sessions révoquées. Les pages publiques d’aperçu d’aujourd’hui ne sont pas protégées ; elles n’exposent que des données fictives et ne doivent jamais recevoir de données réelles avant protection serveur.

## Référentiel et matrice proposée

Les entrées ci-dessous sont des permissions atomiques ; une case accordée n’implique aucune autre permission. `M` = responsable recrutement de la société active ; `R` = recruteur de la société active ; `S` = super-admin plateforme ; `A` = admin plateforme ; `C` = candidat ; `T` = formateur ; `P` = prestataire. Les permissions personnelles de compte et notification sont accordées à tout compte actif et limitées à son propriétaire. Ces valeurs sont des propositions de produit, pas une configuration réelle.

| Permission(s) | Portée et accès par défaut |
|---|---|
| `users.view`, `users.manage`, `audit.view`, `jobs.moderate` | plateforme : S, A ; données minimales, opérations sensibles auditées. |
| `roles.manage` | plateforme : S seulement ; ne peut pas supprimer la dernière administration active ; aucune auto-élévation. |
| `recruiter.dashboard.view`, `company.view`, `jobs.view`, `jobs.create`, `jobs.update`, `jobs.delete`, `jobs.publish`, `jobs.archive` | société active : M, R ; restrictions d’état et propriété serveur. |
| `company.create_own` | compte recruteur vérifié sans société active : création ; le créateur devient M de la société créée. |
| `company.manage`, `team.view`, `team.manage` | société active : M ; M ne peut ni se retirer ni rétrograder si dernier manager actif. |
| `applications.view`, `applications.status.update`, `applications.notes.view`, `applications.notes.create`, `applications.cv.view`, `interviews.view`, `interviews.manage` | société active : M, R ; le CV est une permission distincte. Le dashboard exige aussi `applications.view` et `notifications.view_own` pour ses listes. |
| `account.view_own`, `account.update_own`, `notifications.view_own`, `notifications.update_own` | compte actif : tous les rôles, uniquement données personnelles. |
| `candidate.manage_own` | C, données du titulaire uniquement. |
| `training.manage_own` | T, données du titulaire uniquement. |
| `services.manage_own` | P, données du titulaire uniquement. |

**Transition du vocabulaire de démonstration :** l’actuel `recruitment.manage` de `lib/admin-permissions-demo.ts` est un groupe d’aperçu, pas une permission serveur. Pour un éventuel migrateur, il désigne les permissions atomiques recruteur des lignes dashboard/offres et candidatures/entretiens ci-dessus, mais **pas** `company.manage` ni `team.manage` ; l’ancienne case `team.manage` représente ici `team.view` + `team.manage` + `company.manage`. Ce mapping est une proposition explicite, non appliquée au frontend. Les anciens `admin`/`recruiter` de l’équipe deviennent `recruitment_manager`/`recruiter` : un admin plateforme n’est pas automatiquement manager d’entreprise. Ne pas mapper les droits en production sans migration approuvée et contrôle Laravel.

## Sécurité et administration

- Laravel vérifie identité, statut, email, permission, appartenance, propriété et état de la ressource, y compris documents et mutations ; l’interface cache ou désactive des actions par ergonomie uniquement.
- Les listes, statistiques et réponses imbriquées sont filtrées selon les mêmes permissions que les routes détaillées. Les métadonnées et le contenu du CV nécessitent `applications.cv.view` ; le profil candidat ordinaire ne contient aucune métadonnée de CV. Les notes internes nécessitent les permissions notes.
- Restreindre l’attribution de rôles et l’octroi de permissions aux acteurs autorisés, empêcher escalade de privilèges, race conditions et suppression du dernier responsable actif par transaction/verrouillage. Journaliser acteur, périmètre, cible, action, résultat, date et corrélation sans mots de passe, jetons ou documents.
- Les spécifications des API d’administration, l’approbation des changements sensibles et le modèle des rôles personnalisés ne sont pas encore définis. Le journal fictif n’est pas un audit serveur.
- Tests indispensables : rôles multiples, compte désactivé, société changée ou appartenance révoquée pendant une session, accès ID d’une autre société, CV sans permission, dernier manager, escalade, règles d’audit et accès concurrent. Aucune de ces garanties n’est aujourd’hui vérifiée par un backend.
