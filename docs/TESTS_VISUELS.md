# Tests visuels de bout en bout

À faire dans le navigateur, sur ordinateur **et** sur téléphone (`npm run dev:mobile`), en thème clair **et** sombre.
Cocher chaque ligne (`[x]`). Noter toute anomalie avec : page, compte utilisé, ce qui était attendu, ce qui s'est passé, capture d'écran.

---

## 0. Préparation

- [ ] `cd apps/api` → `php artisan migrate:fresh --seed`
- [ ] `php artisan storage:link` (une seule fois)
- [ ] API lancée (WampServer ou `php artisan serve`)
- [ ] `php artisan schedule:work` dans un terminal à part (rappels d'entretien et de séance)
- [ ] `cd apps/web` → `npm run dev` (ordinateur) ou `npm run dev:mobile` (téléphone sur le même Wi-Fi)
- [ ] Les codes reçus par e-mail ou SMS s'affichent dans `apps/api/storage/logs/laravel.log` (envoi simulé)
- [ ] Clés IA dans `apps/api/.env` (`AI_PROVIDER=gemini`, `AI_FALLBACK_PROVIDER=grok`) — **données fictives uniquement**

### Comptes à utiliser

| Compte | Accès | Rôle dans les tests |
|---|---|---|
| `admin@edl.local` / `password` | créé par le seeder | Administrateur (double authentification à activer à la 1re connexion) |
| `candidat@edl.local` / `password` | créé par le seeder | Candidat et apprenant |
| Recruteur | à créer (§2) | Entreprise qui publie des offres |
| Organisme de formation | à créer (§2) | Organisme qui publie des formations |
| Formateur | à créer (§2) | Simple membre de l'organisme, désigné formateur |
| Modérateur | à créer puis rôle donné par l'admin (§9) | Modération |

Astuce : utiliser une fenêtre de navigation privée par compte pour rester connecté à plusieurs comptes en même temps.

---

## 1. Site public et apparence

- [ ] Accueil : en-tête et pied de page d'origine, logo, menu Accueil / Emplois / Formations / Services / À propos
- [ ] Le mot « EDL » n'apparaît que dans le logo (en-tête, pied de page) et le titre de l'onglet
- [ ] Bouton de thème : clair ↔ sombre, le choix reste après rechargement, aussi sur téléphone
- [ ] Pages À propos, Services, Identité, Tarifs, Contact, documents légaux : s'affichent sans erreur
- [ ] Page introuvable (`/nimporte-quoi`) : message propre
- [ ] Téléphone : menu, boutons et formulaires utilisables sans zoom ni défilement horizontal

## 2. Inscription, connexion, sécurité

- [ ] Inscription par e-mail : code reçu (journal), vérification, arrivée sur `/espace` avec message de bienvenue et identifiant affiché
- [ ] Inscription par téléphone (format 08…/+243…) : même parcours
- [ ] Mauvais code : message clair ; renvoi du code limité dans le temps
- [ ] Créer ainsi 3 comptes : **Recruteur**, **Organisme**, **Formateur** (profils choisis à l'inscription ou dans Paramètres → Profils)
- [ ] Connexion mot de passe → arrivée sur `/espace` ; connexion depuis une offre → retour sur l'offre
- [ ] Connexion par code (sans mot de passe)
- [ ] Mot de passe oublié → code → nouveau mot de passe → connexion
- [ ] Paramètres → Sécurité : changer le mot de passe, activer la double authentification (application d'authentification), voir les appareils, en déconnecter un, voir l'historique des connexions
- [ ] Déconnexion depuis le menu de l'espace (ordinateur et téléphone)
- [ ] `/espace` et `/admin` sans être connecté → renvoi vers la connexion

## 3. Profil et localisation (toute la RDC)

Compte candidat :
- [ ] Modifier le profil : photo (s'affiche dans le menu et le profil), titre, présentation
- [ ] Ville : liste groupée par province, Kinshasa en tête, chefs-lieux d'abord
- [ ] Kinshasa → Commune (24, liste) → Quartier : liste officielle (ex. Kimbanseke : 46 quartiers) ; « Autre quartier… » permet la saisie libre
- [ ] Lubumbashi → communes de Lubumbashi ; quartier en saisie libre
- [ ] Uvira (cité) → message « communes pas encore répertoriées », la ville suffit
- [ ] « Autre localité… » → saisie libre (ex. Mbanza-Ngungu, Kongo-Central)
- [ ] Changer de ville efface la commune et le quartier précédents
- [ ] Position GPS : le navigateur demande l'accord ; refuser n'empêche pas d'enregistrer
- [ ] Compétences, expériences (ville + commune), études et diplômes, documents (CV)
- [ ] Visibilité par élément ; profil public `/profils/{identifiant}` n'affiche que ce qui est public, jamais la date de naissance ni la position exacte
- [ ] Paramètres → Consentements : retirer la géolocalisation efface la position

## 4. Organisations

Compte Recruteur :
- [ ] Créer une entreprise (logo, secteur, ville → commune → quartier, adresse)
- [ ] Le menu de l'espace affiche « MES ORGANISATIONS », l'en-tête « ORGANISATION · rôle »
- [ ] Inviter le compte Formateur ; l'invitation apparaît chez lui, il l'accepte
- [ ] Rôles dans l'équipe : changer un rôle, retirer un membre
- [ ] Demande de vérification avec justificatifs (PDF) ; les justificatifs ne sont pas accessibles publiquement
- [ ] Annuaire `/entreprises` : filtre par ville ; fiche publique de l'entreprise

Compte Organisme :
- [ ] Créer une organisation de type « organisme de formation » ; l'en-tête affiche « ORGANISME DE FORMATION »
- [ ] Inviter le compte Formateur comme simple membre

### Comptes et rubriques
- [ ] Inscription : cocher « Je recrute » décoche « Je cherche un emploi » (et inversement)
- [ ] Code de vérification saisi : arrivée directe sur `/espace` avec le message de bienvenue (plus de page bloquée)
- [ ] Création d'une organisation par un candidat : avertissement jaune « la recherche d'emploi sera désactivée » ; après création, le menu n'a plus la section EMPLOI
- [ ] Paramètres → profils : « Je cherche un emploi » grisé pour un compte qui recrute
- [ ] Compte qui recrute, URL `/espace/emploi/candidatures` saisie à la main : renvoi vers `/espace`
- [ ] Fiche d'une offre de sa propre organisation (même simple membre) : pas de bouton Postuler, message « publiée par votre organisation »
- [ ] Fiche d'une offre d'une autre organisation avec un compte recruteur : message « votre compte recrute pour une organisation »
- [ ] Compte de l'équipe : arrive sur `/admin`, jamais de rubrique emploi

## 5. Emplois et recrutement

Compte Recruteur :
- [ ] Nouvelle offre : tous les champs, ville → commune, salaire USD/CDF, questions, compétences
- [ ] Assistant de rédaction (IA) : propose un texte, rien n'est enregistré sans « Enregistrer »
- [ ] Publier ; poste en télétravail : le lieu devient facultatif
- [ ] Offre contenant une demande d'argent (« frais de dossier ») : publiée mais signalée aux modérateurs (§9)

Compte candidat :
- [ ] `/emplois` : recherche, « Toute la RDC » / une ville, filtre des communes de la ville choisie ; une offre en télétravail apparaît dans toutes les villes
- [ ] Vue Carte (si interrupteur ouvert) : marqueurs, position de l'utilisateur
- [ ] Fiche d'une offre : correspondance expliquée (compétences, expérience, études, distance, disponibilité) si « Correspondance » est ouverte
- [ ] Sauvegarder, postuler avec CV et réponses ; lecture du CV par l'IA (accord IA demandé avant)
- [ ] Mes candidatures : filtres Toutes / En cours / Terminées

Compte Recruteur :
- [ ] Candidatures en Kanban, déplacement d'une étape à l'autre, historique
- [ ] Résumé de candidature par l'IA (seulement si le candidat a donné son accord IA)
- [ ] Candidats suggérés pour une offre
- [ ] Proposer un entretien (présentiel : ville → commune, adresse) ; le candidat confirme ou demande un report
- [ ] Jour de l'entretien : le candidat affiche son QR, le recruteur le scanne (`Entretiens → Scanner`) ; double scan refusé
- [ ] Compte rendu et évaluation de l'entretien

## 6. Formations — côté organisme

Compte Formateur (après avoir été désigné formateur d'une formation) :
- [ ] Le menu affiche la section ENSEIGNEMENT : « Formations que j'anime » et « Pointer les présences »
- [ ] `/espace/enseignement` : compteurs, prochaines séances, liste des formations avec l'organisme ; un clic ouvre la gestion de la formation
- [ ] Formateur sans formation : message avec son identifiant EDL à communiquer à l'organisme, bouton « Créer mon organisme de formation »
- [ ] Tableau de bord `/espace` : bloc « Enseignement »
- [ ] « Pointer les présences » : le scanner s'ouvre et valide le QR d'un apprenant pendant la séance

Ouvrir d'abord l'interrupteur **« Formations »** (§9). Compte Organisme :
- [ ] Onglet « Formations » de l'organisation : indicateurs, liste vide, bouton « Nouvelle formation »
- [ ] **Formation A — en ligne, gratuite, attestation de réussite (note 60 %)** : créer le brouillon → onglet Contenu
  - [ ] Ajouter 2 parties, une leçon texte (cochée « aperçu gratuit »), une vidéo YouTube, un document PDF (téléversé après création), une ressource externe
  - [ ] Ajouter un quiz d'entraînement (2 tentatives max) et un examen final ; rédiger les questions (choix unique et multiple, explications)
  - [ ] « Proposer des questions avec l'IA » (si interrupteur IA ouvert) : questions ajoutées à relire, rien n'est enregistré avant « Enregistrer les questions »
  - [ ] Monter / descendre des leçons, renommer et supprimer une partie (ses leçons restent)
  - [ ] Publier sans leçon → message « ajoutez au moins une leçon » ; publier une fois complète
  - [ ] Image de couverture (refus d'une image trop petite)
- [ ] **Formation B — présentiel, payante 20 USD, 2 places, attestation de participation (présence 50 %)**
  - [ ] Onglet Séances : 2 séances aujourd'hui, d'une heure chacune (dans 30 min, puis dans 2 h), ville → commune → quartier, adresse
  - [ ] Séance trop longue (plus de 24 h) ou fin avant début → refusée
  - [ ] Désigner le compte Formateur comme formateur
  - [ ] Publier
- [ ] **Formation C — mixte, classe virtuelle** : séance « Classe virtuelle » sans lien → refusée ; avec lien Jitsi/Meet → acceptée
- [ ] **Formation D — interne** (« Membres de l'organisation uniquement ») : publier, puis Inscrits → « Inscrire des membres » avec échéance

## 7. Formations — côté apprenant

Compte candidat :
- [ ] `/formations` : catalogue, filtres (catégorie, modalité, niveau, gratuite/payante, avec attestation), tri ; ville Goma → seules les formations en ligne
- [ ] La formation interne D n'apparaît pas et son adresse donne « introuvable »
- [ ] Fiche de A : programme, aperçu gratuit ouvrable sans inscription ; favoris ; signaler
- [ ] S'inscrire à A → arrivée dans « Mes formations » ; menu « FORMATION » de l'espace (Mes formations, Formations favorites, Mes attestations)
- [ ] Suivre les leçons : « Terminer et continuer », barre de progression, vidéo intégrée, téléchargement du PDF
- [ ] Quiz d'entraînement : corrections affichées, tentatives limitées
- [ ] Examen final raté : pas de correction affichée ; réussi → formation terminée, attestation délivrée (notification)
- [ ] Laisser un avis (après la moitié du contenu ou une séance) ; il apparaît sur la fiche (prénom + initiale)
- [ ] « Formations pour vos objectifs » : après avoir sauvegardé une offre demandant une compétence enseignée par A (et non présente dans le profil)
- [ ] Tableau de bord `/espace` : bloc « Mes formations en cours »

Formation B (payante) :
- [ ] S'inscrire : la fenêtre annonce le prix et le règlement direct à l'organisme ; inscription « en attente de paiement », contenu verrouillé
- [ ] Un 3e compte qui s'inscrit après 2 inscrits → « Complet »

## 8. Formations — règlements, présence, attestations

Compte Organisme, formation B → Inscrits :
- [ ] Filtre « Règlement à confirmer » ; « Confirmer le règlement » avec une référence → l'apprenant a accès (notification)
- [ ] « Offrir l'inscription » (motif obligatoire) sur un autre inscrit
- [ ] Apprenant : annuler son inscription payée → « remboursement à effectuer » ; organisme → « Marquer comme remboursé »

Présence (séance qui commence dans 30 min) :
- [ ] Apprenant, depuis le téléphone : « Mon QR de présence » visible dès 1 h avant la séance, renouvelé toutes les 2 minutes
- [ ] Formateur : Formations → « Scanner la présence » → présence enregistrée avec le nom ; second scan refusé
- [ ] Un compte sans lien avec l'organisme ne peut pas valider un QR
- [ ] Liste d'appel : cocher / décocher une présence à la main (impossible avant le début de la séance)
- [ ] Rappel de séance (envoyé dans les 24 h qui précèdent) reçu par l'apprenant dans la cloche, avec `schedule:work`, une seule fois
- [ ] Annuler une séance (motif) → inscrits prévenus

Clôture :
- [ ] « Clôturer » avant la dernière séance → refusé
- [ ] Après la fin de la 2e séance → attestation de participation pour ceux qui ont au moins 50 % de présence (présent à 1 séance sur 2)
- [ ] Fiche d'un inscrit : leçons, présences, tentatives, conditions manquantes
- [ ] « Délivrer l'attestation » à un inscrit qui ne remplit pas les conditions → refusé avec la raison

Attestations :
- [ ] « Mes attestations » → page de l'attestation : nom, formation, organisme, date, résultat, QR
- [ ] Scanner le QR avec un autre téléphone → page de vérification « authentique et valide »
- [ ] `/attestations` : saisir le code sans tirets et en minuscules → trouvée ; code inventé → message propre
- [ ] Imprimer (Ctrl+P) : mise en page propre
- [ ] Organisme : révoquer l'attestation (motif) → la vérification affiche « Révoquée » avec le motif
- [ ] « Annuler la formation » C (motif) : inscrits prévenus, règlements reçus à rembourser

Compte Formateur (simple membre) :
- [ ] Ne voit que ses formations ; modifie le contenu et les séances, enregistre la présence
- [ ] Ne voit pas les boutons Publier / Archiver / Règlements / Réglages

## 9. Administration et modération

Compte admin (double authentification obligatoire) :
- [ ] Connexion → arrivée directe sur `/admin` ; le menu ne montre ni candidatures ni organisations personnelles
- [ ] Tableau de bord : blocs Utilisateurs, Organisations, Offres, Candidatures, Entretiens, **Formations**, Signalements
- [ ] Fonctionnalités : ouvrir « Formations », « Présence aux séances par QR code », « IA : aide à la création de quiz » (motif obligatoire) ; mode Pilote limité à des comptes choisis
- [ ] Utilisateurs : rechercher, fiche (ville affichée), suspendre (jetons révoqués), réactiver ; donner le rôle Modérateur à un compte
- [ ] Un compte admin ne peut ni postuler, ni s'inscrire à une formation, ni créer d'organisation
- [ ] Vérifications d'organisations : examiner les justificatifs, valider ou refuser avec motif
- [ ] Offres à vérifier : l'offre « frais de dossier » est listée avec ses raisons ; « vérifiée » la retire de la liste
- [ ] Signalements : signaler une formation depuis sa fiche → apparaît « Formation » ; boutons Suspendre / Rétablir
- [ ] Formations : suspendre (motif) → disparaît du catalogue, l'organisme voit le motif, les inscrits gardent l'accès ; rétablir
- [ ] Villes et quartiers : ajouter une cité (ex. Mbanza-Ngungu, Kongo-Central), une commune, des quartiers (un par ligne, doublons ignorés), corriger un nom ; la nouvelle ville apparaît dans les formulaires (cache d'1 h côté site)
- [ ] Journal d'audit : chaque action ci-dessus y figure avec son auteur et son motif

## 9 bis. Services — missions, devis, contrats, litiges

Préparation : Administration → Fonctionnalités → ouvrir « Services » (et « IA : aide à la rédaction des missions / des devis » pour tester l'assistant). Trois comptes : un client (particulier), un prestataire, un recruteur d'entreprise.

Compte prestataire :
- [ ] Menu PRESTATIONS → « Proposer mes services » : présentation, 1 à 5 domaines, ville → commune, rayon, tarif, disponibilité → le menu devient « Missions pour moi / Mes devis / Mon profil prestataire / Pointer mon arrivée »
- [ ] Ajouter deux réalisations avec photo ; elles apparaissent sur `/services/prestataires/<EDL-ID>`
- [ ] Décocher « Apparaître dans l'annuaire » → absent de `/services/prestataires`

Compte client :
- [ ] `/services` : domaines avec compteurs, missions récentes, « Comment ça marche »
- [ ] Publier une mission : catégorie, description (assistant IA si ouvert), budget forfait 300–600 USD, sur place à Kinshasa → commune, adresse précise, pièce jointe PDF → enregistrée en brouillon, puis « Publier »
- [ ] La page publique de la mission montre la commune et la ville, jamais l'adresse ; la mission apparaît dans `/services/missions` (filtres catégorie, urgent, tri)
- [ ] Prestataires suggérés : correspondance expliquée ; « Inviter » → le prestataire reçoit l'invitation (cloche + « Missions pour moi »)
- [ ] Mission « sur invitation » : invisible dans la recherche, visible des seuls invités

Compte prestataire :
- [ ] Ouvrir la mission → « Proposer un devis » : prix 500, délai 10 jours, démarche, deux jalons (300 + 200) ; total faux → message clair ; assistant IA si ouvert
- [ ] « Mes devis » : statut « Envoyé », modifier, retirer
- [ ] Un membre de l'entreprise qui publie la mission ne peut pas y répondre (message « publiée par vous ou votre organisation »)

Compte client :
- [ ] « Mes missions » → la mission : devis comparables (le moins cher, le plus rapide), détail, correspondance, présélection, écarter avec motif (le prestataire est prévenu)
- [ ] Accepter un devis : conditions affichées, case à cocher obligatoire → contrat « En attente de signature » ; pas encore d'adresse ni de téléphone partagés

Compte prestataire :
- [ ] Contrat : relire, cocher, signer → « En cours » ; l'adresse, la position et le téléphone du client apparaissent ; les autres devis sont écartés et leurs auteurs prévenus
- [ ] (Autre essai) Refuser le contrat → la mission redevient ouverte

Pendant le contrat :
- [ ] Client : afficher le QR de pointage ; prestataire : « Pointer mon arrivée », cocher « Joindre ma position » → arrivée enregistrée, distance affichée, client prévenu
- [ ] Messagerie : messages et fichiers ; les événements (signature, livraison…) s'y inscrivent
- [ ] Prestataire : « Livrer ce jalon » avec photo et lien ; client : « Demander des corrections » (motif de 15 caractères au moins) ; prestataire : livrer les corrections ; client : « Valider »
- [ ] Client : « Déclarer le règlement » (Mobile Money, référence) ; prestataire : « Confirmer la réception » ; totaux déclarés / confirmés à jour
- [ ] Dernier jalon validé → contrat « Terminé », mission « Terminée »
- [ ] Avis : le premier avis reste « en attente de publication » ; dès que l'autre partie note, les deux paraissent ; note visible sur la page du prestataire

Litiges (sur un autre contrat en cours) :
- [ ] Client : « Ouvrir un litige » (motif, faits, solution souhaitée, preuve) → contrat « En litige », livrer et valider deviennent impossibles, le prestataire est prévenu
- [ ] Prestataire : répondre dans le litige avec une pièce jointe
- [ ] Modérateur : Administration → Litiges → le litige : preuves (livraisons, messages, pointages), « Prendre en médiation », message aux deux parties, « Rendre la décision » (motivation de 30 caractères au moins) → les deux parties reçoivent la décision ; le contrat reprend, se termine ou s'annule selon le choix
- [ ] Un agent financier ne voit pas les litiges ; un compte sans lien avec le contrat reçoit « introuvable »

Administration :
- [ ] Tableau de bord : blocs Missions ouvertes, Contrats de prestation, Litiges en cours
- [ ] Missions et catégories : une mission demandant des « frais de dossier » aux prestataires est marquée « Risque élevé » ; suspendre (motif) → disparaît de la recherche, le client est prévenu ; rétablir
- [ ] Catégories : ajouter, renommer, changer l'icône, masquer
- [ ] Fermer « Services » : menus SERVICES et PRESTATIONS absents, `/services` redevient la page de présentation

## 10. Notifications et interrupteurs fermés

- [ ] Cloche : compteur, liste, lu / non lu, liens vers la bonne page (candidature, entretien, formation)
- [ ] Paramètres → Notifications : couper les e-mails « Formations » → plus d'e-mail de formation dans le journal, la cloche continue
- [ ] Fermer « Formations » : le menu Formations disparaît de l'espace, `/formations` redevient la page de présentation, l'API refuse les inscriptions
- [ ] Fermer « Correspondance » : plus de score sur les offres
- [ ] Couper l'IA (`AI_PROVIDER=none`) : les boutons IA affichent « assistant indisponible », tout le reste fonctionne

## 11. Avant de valider

- [ ] Aucune erreur rouge dans la console du navigateur (F12) pendant les parcours
- [ ] `apps/api/storage/logs/laravel.log` : aucune erreur inattendue
- [ ] Connexion lente (F12 → Réseau → « 3G lente ») : les pages restent utilisables, les boutons montrent un chargement
- [ ] `php artisan test` : tout vert
