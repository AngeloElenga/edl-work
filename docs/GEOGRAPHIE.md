# Référentiel géographique (Module H)

## Structure

provinces (26) → cities (villes et cités) → communes → quartiers

| Table | Contenu initial | Source |
|---|---|---|
| provinces | 26 provinces | Constitution, art. 2 |
| cities | 34 villes (entités administratives, dont les 26 chefs-lieux) + 7 cités en cours de transformation (Kasumbalesa, Tshimbulu, Kasaji, Oicha, Uvira, Baraka, Kamituga) | Annexes électorales (CENI), Wikipédia « Cities / Communes of the DRC » |
| communes | 139 communes urbaines (24 à Kinshasa, groupées par district Funa, Lukunga, Mont-Amba, Tshangu) | idem |
| quartiers | 365 quartiers officiels de Kinshasa | Hôtel de Ville de Kinshasa, relevé du 19 juin 2024 |

Données : `apps/api/database/data/rdc_geographie.php` et `kinshasa_quartiers.php`.
Seeders : `GeographySeeder` (provinces, villes, communes) puis `KinshasaQuartiersSeeder`. Les deux sont idempotents.

Le slug d'une commune est unique **par ville** (Kalamu existe à Kinshasa et à Boma, Kabondo à Kisangani, Boma, Kabinda et Lusambo). Les communes se désignent donc par leur identifiant.

## Fiches localisées

`user_profiles`, `organizations`, `job_offers` : `city_id`, `locality`, `commune_id`, `quartier_id`, `quartier_name`.
`experiences` : `city_id`, `commune_id` (+ `location` libre).

Règles (trait `App\Models\Concerns\HasLocation`, appliqué à chaque enregistrement) :
- la ville se déduit de la commune ;
- changer de ville sans nouvelle commune efface la commune et le quartier devenus incohérents ;
- une ville du référentiel efface la localité libre (`locality` sert aux localités absentes : territoires, cités non listées) ;
- un quartier de la liste efface le quartier saisi librement.

Validation (`App\Http\Requests\Concerns\ValidatesLocation`) : la commune doit appartenir à la ville envoyée, le quartier à la commune.

## API

| Méthode | Route | Accès | Rôle |
|---|---|---|---|
| GET | `/api/v1/geo/provinces` | public | 26 provinces (+ nombre de villes) |
| GET | `/api/v1/geo/cities?province=` | public | Villes et cités (+ province, nombre de communes) |
| GET | `/api/v1/geo/communes?city_id=&city=&district=` | public | Communes (+ ville, nombre de quartiers) |
| GET | `/api/v1/geo/communes/{id}/quartiers` | public | Quartiers d'une commune |
| POST | `/api/v1/admin/geo/cities` | geo.manage | Ajouter une ville ou une cité |
| PUT | `/api/v1/admin/geo/cities/{id}` | geo.manage | Corriger nom, statut, coordonnées |
| POST | `/api/v1/admin/geo/cities/{id}/communes` | geo.manage | Ajouter une commune |
| PUT | `/api/v1/admin/geo/communes/{id}` | geo.manage | Corriger une commune |
| POST | `/api/v1/admin/geo/communes/{id}/quartiers` | geo.manage | Ajout groupé (`names[]`, doublons ignorés) |
| PUT | `/api/v1/admin/geo/quartiers/{id}` | geo.manage | Corriger un quartier |

Pas de suppression : une entrée utilisée par des fiches se corrige en la renommant. Chaque modification est journalisée (audit).

Recherche d'offres : `city_id`, `province_id`, `commune_id`. Les postes en télétravail restent proposés quand on filtre par ville ou province. Organisations : `city_id`, `commune_id`.

## Correspondance (distance)

Sans positions GPS : même commune = 15/15, même ville = 9/15, autre ville = 0/15 ; critère non compté si l'une des localisations manque.

## Interface

- Champs « Ville → Commune → Quartier » (`components/geo/location-fields.tsx`) : villes groupées par province, « Autre localité… » en saisie libre, « Autre quartier… » quand la liste existe.
- Recherche : « Toute la RDC » ou une ville ; filtre des communes de la ville choisie.
- Administration : `/admin/geographie` (villes par province, ajout) et `/admin/geographie/{ville}` (communes, quartiers).

## Prochaines données à intégrer

Quartiers officiels des autres villes (mairies) et coordonnées des communes, au fur et à mesure qu'ils sont obtenus, depuis l'administration.
