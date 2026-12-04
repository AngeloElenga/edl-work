# EDL Work — application web

**Une seule application** avec toutes ses fonctionnalités (emplois, formations, services, identité professionnelle, entreprises) : un compte, une connexion, une barre de navigation, une cloche de notifications et un espace personnel communs. Chaque fonctionnalité s'ouvre avec son interrupteur côté Laravel (`GET /api/v1/features`).

Le design est celui de la maquette d'origine ; thème clair et sombre (choix mémorisé sur l'appareil, sinon réglage du système).

## Démarrer

```bash
cp .env.example .env.local   # EDL_API_URL=http://127.0.0.1:8000/api/v1
npm install
npm run dev                  # http://localhost:3000
```

L'API Laravel doit tourner (`php artisan serve` dans `apps/api`).

**Tester sur un téléphone** (même Wi-Fi) : `npm run dev:mobile`, puis ouvrir `https://<adresse IP du PC>:3000` sur le téléphone et accepter l'avertissement de certificat (certificat de développement). Le https est obligatoire pour que le navigateur demande l'autorisation de localisation.

## Principes

- **Pas d'appel direct du navigateur vers Laravel.** Le navigateur appelle `/bff/...` ; le serveur Next.js relaie vers Laravel avec le jeton Sanctum gardé dans un cookie `httpOnly` (`edl_token`). Les actions qui délivrent un jeton passent par `/bff/session/{login|verify|login-code|mfa|logout}`.
- **Laravel décide des permissions.** Les menus ne sont qu'un confort ; `proxy.ts` ne fait que rediriger vers la connexion.
- **Une page = un `page.tsx` court** qui assemble des composants ; un composant par fichier ; aucune donnée fictive.
- **URL en français.**

## Structure

```text
app/
├── (site)/              # pages publiques avec la barre commune
│   ├── page.tsx         # accueil
│   ├── emplois/         # recherche (filtres, commune, autour de moi) et détail d'offre
│   ├── entreprises/     # annuaire et fiche d'organisation
│   ├── formations/ services/ identite/   # fonctionnalités pas encore ouvertes
│   ├── a-propos/ tarifs/ contact/ legal/[doc]/
├── (auth)/              # connexion, inscription, verification, mot-de-passe-oublie
├── espace/              # espace personnel unique, menu par fonctionnalité
│   ├── page.tsx         # tableau de bord
│   ├── notifications/
│   └── emploi/          # candidatures (+ détail), sauvegardes
├── bff/                 # relais serveur vers Laravel
components/
├── ui/ layout/ providers/ theme/ common/
├── auth/ jobs/ organizations/ espace/
hooks/                   # use-action, use-countdown
lib/
├── api/client.ts        # appels navigateur → /bff
├── server/              # appels Laravel côté serveur (jeton, session, interrupteurs)
├── types/               # types alignés sur les ressources de l'API
├── discover.ts          # pages de présentation des fonctionnalités à venir
├── espace-nav.ts        # menu de l'espace selon profils, organisations, interrupteurs
legacy/                  # ancienne maquette (données fictives), exclue de la compilation, à supprimer quand tout est rebranché
```
