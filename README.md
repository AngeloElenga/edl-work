# EDL Work — Electronic Digital Lab

Plateforme professionnelle intégrée (emploi, formation, sous-traitance, identité professionnelle) lancée à Kinshasa, RDC.

**EDL — Connecter les compétences aux opportunités.**

## Structure

```
edl-work/
├── apps/
│   ├── api/       # Laravel + MySQL (API REST /api/v1)
│   ├── web/       # Next.js + TypeScript
│   └── mobile/    # Flutter (plus tard)
├── docs/
│   └── PROJECT_CONTEXT.md   # contexte, périmètre, décisions
└── README.md
```

## Démarrage local

### API (Laravel)
Prérequis : PHP 8.x, Composer, MySQL (WampServer).

```bash
cd apps/api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

### Web (Next.js)
Prérequis : Node.js, pnpm.

```bash
cd apps/web
pnpm install
pnpm dev
```

## Branches Git

- `main` : version stable
- `develop` : intégration
- `feature/<nom>` : nouvelle fonctionnalité
- `fix/<nom>` : correction

Ne jamais committer `.env`, mots de passe, clés API ou secrets.

## Documentation

- [Contexte du projet](docs/PROJECT_CONTEXT.md)
- Audits du frontend : `apps/web/docs/`
