# Services : sous-traitance et prestations (module C)

Cahier des charges §C.1 à §C.7, §8 phase 3. Interrupteur : `services` (off par défaut).

## Acteurs

| Rôle | Qui | Ce qu'il fait |
|---|---|---|
| Client | Tout compte personnel (particulier), ou l'équipe d'une organisation (propriétaire, administrateur, recruteur) | Publie des missions, invite des prestataires, compare et accepte un devis, valide les livraisons, déclare les règlements |
| Prestataire | Compte avec le profil « Prestataire » et un profil de prestataire | Répond aux missions par devis, signe le contrat, livre, confirme les règlements reçus, pointe son arrivée |
| Médiateur | Équipe EDL avec la permission `disputes.handle` (administrateur, modérateur) | Accompagne les litiges et rend une décision écrite |

Personne ne répond à une mission de sa propre organisation. Les comptes de l'équipe EDL ne publient pas de mission et ne sont pas prestataires.

## Parcours

1. **Mission** (`draft → open → closed → awarded → completed`, ou `cancelled`, `suspended`) : catégorie, description, livrables, compétences, budget (forfait, jour, heure, sur devis ; USD ou CDF), lieu (sur place, à distance, mixte), dates, date limite des devis, urgence, diffusion publique ou sur invitation, pièces jointes privées (5 au plus). Publication : description de 50 caractères, catégorie, ville si sur place, coordonnée vérifiée. Chaque publication est examinée (argent demandé aux prestataires, contact hors plateforme, activité illicite ; avis de l'IA si `ai_moderation` est ouvert).
2. **Devis** (`submitted → accepted / rejected / withdrawn / declined`) : un par prestataire et par mission ; prix, délai, début, démarche, jalons dont la somme est exactement le prix (10 au plus, chacun dans le délai), garantie, conditions, validité. Modifiable tant qu'il est en lice. Le client compare, présélectionne, écarte (motif facultatif, prestataire prévenu).
3. **Contrat** (`pending_signature → active → completed`, ou `cancelled`, `disputed`) : créé quand le client accepte (sa signature, horodatée avec l'adresse IP). Contenu figé (objet, prix, jalons, règlement, réception, garantie, annulation, litige) et empreinte SHA-256 du texte. Le prestataire signe en renvoyant l'empreinte qu'il a lue : si le texte a changé, la signature est refusée. Avant cette signature, le prestataire peut refuser et le client retirer son acceptation : la mission redevient ouverte. Après : les autres devis sont écartés, l'adresse précise, la position et les coordonnées vérifiées des parties sont partagées.
4. **Jalons** (`pending → in_progress → submitted → revision_requested → approved`) : le prestataire livre (message, 10 fichiers privés, liens) ; le client valide ou demande des corrections (motif de 15 caractères au moins). Le dernier jalon validé termine le contrat et la mission.
5. **Règlements** : aucun argent ne transite par la plateforme avant le module Finances. Le client déclare un règlement (moyen, référence) ; le prestataire confirme l'avoir reçu. Ce sont des déclarations, journalisées.
6. **Annulation** d'un contrat en cours : par l'une des parties, motif obligatoire (10 caractères). Les jalons validés restent dus.
7. **Pointage** (`mission_qr_checkin`) : le client affiche un QR signé (2 minutes) ; le prestataire le scanne. Position facultative, enregistrée une seule fois avec son accord, distance au lieu calculée. Un pointage toutes les 30 minutes au plus.
8. **Messagerie** du contrat : messages et fichiers ; les événements (signatures, livraisons, validations, règlements, litiges) y sont écrits par la plateforme. Notifications dans l'application seulement (pas d'e-mail à chaque message). Fermée 30 jours après une annulation.
9. **Litiges** (`open → mediation → resolved`, ou `withdrawn`) : sur un contrat en cours, ou dans les 30 jours après sa fin ou son annulation. Motif, faits (30 caractères), solution souhaitée, preuve. Le contrat passe « En litige » : livraisons et validations suspendues. Messages et preuves visibles des deux parties et de la médiation. Seule la personne qui l'a ouvert peut le retirer. La médiation rend une décision (accord, en faveur du client, du prestataire, partagée) motivée (30 caractères) et choisit la suite : reprise, contrat terminé, contrat annulé. Journal d'audit. La décision est une recommandation : la plateforme ne déplace pas d'argent et n'empêche pas un recours devant les juridictions.
10. **Avis croisés** : après la fin du contrat (ou une annulation après démarrage), dans les 60 jours ; note globale, qualité, délais, communication, commentaire. Publiés ensemble quand les deux parties ont évalué, ou 14 jours après le premier avis (`services:remind`). La modération peut masquer un avis.

## Correspondance et IA

- `service_matching` (on) : correspondance mission ↔ prestataire expliquée — domaine (25), compétences (30), zone d'intervention (20 : distance et rayon de déplacement, sinon commune et ville), réputation (15), disponibilité (10). Un critère inconnu n'est pas compté. Sert aux missions suggérées au prestataire, aux prestataires suggérés au client et à la comparaison des devis.
- `ai_mission_writing` : brouillon de description, de livrables et de compétences à partir du titre et de notes (texte du client seulement).
- `ai_quote_assistant` : démarche et jalons proposés à partir du texte public de la mission et des notes du prestataire ; les montants sont recalculés pour faire exactement le prix indiqué.

## Rappels (`php artisan services:remind`, chaque jour à 7 h 40, heure de Kinshasa)

- Livraison en attente de validation depuis 7 jours : rappel au client (puis tous les 7 jours).
- Jalon dû le lendemain : rappel au prestataire.
- Avis restés seuls depuis 14 jours : publiés.

## API (préfixe `/api/v1`)

Public (`feature:services`) : `GET service-categories`, `GET missions` (q, category_id, city_id, commune_id, workplace, budget_type, budget_min + currency, urgent, lat/lng/radius_km, sort), `GET missions/{id ou slug}`, `GET providers`, `GET providers/{edl_id}`, `GET providers/{edl_id}/reviews`.

Prestataire : `GET|PUT me/provider-profile`, `POST me/provider-profile/portfolio`, `POST|DELETE me/provider-profile/portfolio/{id}`, `GET me/mission-suggestions`, `GET me/mission-invitations`, `POST missions/{id}/quotes`, `POST missions/{id}/ai-quote`, `GET me/quotes`, `GET|PUT quotes/{id}`, `POST quotes/{id}/withdraw`, `POST contracts/check-in`.

Client : `GET|POST me/missions`, `POST me/missions/ai-draft`, `GET|PUT|DELETE manage/missions/{id}`, `POST manage/missions/{id}/publish|close|cancel|attachments|invitations`, `DELETE manage/missions/{id}/attachments/{a}`, `GET manage/missions/{id}/quotes|suggested-providers`, `POST quotes/{id}/shortlist|reject|accept`, `GET missions/{id}/attachments/{a}`.

Contrats (les deux parties) : `GET me/contracts?role=&state=`, `GET contracts/{id}`, `POST contracts/{id}/sign|release|cancel|review|disputes`, `GET|POST contracts/{id}/messages`, `GET contracts/{id}/messages/{m}/file`, `GET contracts/{id}/qr`, `GET contracts/{id}/dispute`, `POST milestones/{id}/start|deliver|approve|revision|payment-declared|payment-confirmed`, `GET deliverable-files/{id}`, `POST disputes/{id}/messages|withdraw`, `GET disputes/{id}/messages/{m}/file`.

Administration : `GET admin/missions`, `POST admin/missions/{id}/suspend|restore`, `POST admin/service-reviews/{id}/visibility`, `GET|POST admin/service-categories`, `PUT admin/service-categories/{id}` (`content.moderate`) ; `GET admin/disputes`, `GET admin/disputes/{id}`, `POST admin/disputes/{id}/take|messages|resolve` (`disputes.handle`).

## Confidentialité

- Adresse et position précises d'une mission : client et prestataire retenu seulement, après les deux signatures.
- Pièces jointes de mission : client et comptes prestataires connectés. Livrables, messages et preuves : parties du contrat et médiation.
- Coordonnées (téléphone, e-mail vérifiés) : partagées entre les parties d'un contrat signé.
- Client particulier affiché publiquement par son prénom et l'initiale de son nom.
