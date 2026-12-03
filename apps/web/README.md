# EDL Work

Frontend Next.js pour EDL Work. Cette première étape comprend le site public, un catalogue d’exemples, les écrans de connexion et d’inscription et des aperçus d’espaces. Les offres et formations affichées sont des données de démonstration dans `lib/demo.ts`, sans lien avec des entreprises réelles.

## Démarrage

Installez les dépendances avec `pnpm install`, puis lancez `pnpm dev`. Configurez `NEXT_PUBLIC_API_URL` avec l’URL publique de l’API Laravel, par exemple `http://127.0.0.1:8000/api/v1`.

## Intégration Laravel

`lib/api/client.ts` fournit une base typée avec erreurs, délai et cookies. Les contrats et endpoints doivent être confirmés avec le backend avant de remplacer les données de démonstration. Les formulaires ne simulent aucune opération réussie. Pour Sanctum en mode SPA, configurer les origines de confiance, CORS et les cookies côté Laravel. Le client proposé expose `authApi.csrf()` et transmet le cookie XSRF dans l’en-tête des mutations ; ce flux doit être testé avec le backend avant d’activer l’authentification. Voir `docs/api/authentication-api-contract.md`. La protection des données, les rôles et les permissions doivent être appliqués côté Laravel. Aucun espace de démonstration ne constitue un accès authentifié.

Les autres modules, parcours métier, formulaires et opérations de persistance restent à implémenter et à connecter au backend. L’inventaire détaillé figure dans `docs/PROJECT_FUNCTIONALITY_AUDIT.md`.

Les tests de transport isolés utilisent des réponses `fetch` simulées et ne valident pas Laravel :

```sh
pnpm exec tsc lib/api/client.ts lib/api/auth.ts lib/api/auth-types.ts lib/api/recruiter.ts lib/api/recruiter-types.ts --outDir /tmp/v0-edl-api-tests --module commonjs --target es2022 --lib es2022,dom --skipLibCheck --esModuleInterop
EDL_API_TEST_DIR=/tmp/v0-edl-api-tests node --test tests/api-contract.test.cjs
```
