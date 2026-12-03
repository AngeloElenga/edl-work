# EDL Work — Feuille de route alignée sur le cahier v2.0

Référence : §8 du cahier officiel. Les priorités et critères ci-dessous sont proposés ; ils ne changent pas la séquence officielle. Laravel reste l'unique backend métier ; Next.js/React/TypeScript et Flutter sont les clients prévus. **Point à arbitrer :** §5.3 et §5.6 prescrivent MariaDB, tandis que l'instruction précédente indique MySQL. Ne pas choisir ni migrer silencieusement ; vérifier avec EDL la version, les différences et les contraintes du backend existant.

| Phase officielle | Priorité recommandée | Contenu et dépendances | Critère de sortie proposé |
|---|---|---|---|
| 0 — Conception et fondations | P0 | Architecture modulaire Laravel, modèle EDL-ID, multi-profils et permissions, contrats API/OpenAPI, choix base et partenaires, environnement, UX et tests. | Architecture et contrats validés ; stratégie OTP, sécurité, base, exploitation et isolation documentée. |
| 1 — MVP emploi et identité | P0/P1 | EDL-ID, inscription email/téléphone, OTP, auth et profils, entreprises, offres/candidatures, pipeline, entretiens, notifications, check-in QR, back-office ; dépend phase 0. | Parcours réel de bout en bout, droits intersociétés, QR et audit serveur validés. |
| 2 — Formation | P2 | Catalogue, formateurs, cours, vidéos/documents, progression, quiz, **paiement des inscriptions**, présentiel, **présence QR** et attestations vérifiables ; dépend identité et partenaire de paiement autorisé. | Parcours pédagogique et paiement testés, présence et attestation vérifiables et révocables. |
| 3 — Marketplace et sous-traitance | P2 | Missions, devis, sélection, contrats, suivi, livrables/réception, paiements avec partenaire, commissions, litiges et évaluations. | Parcours réel et financier, rapprochement, droits et recours testés. |
| 4 — Passeport et NFC | P3 | Passeport, CV, portfolio, tests, recommandations, badges, QR dynamique **signé et tournant**, carte NFC et vérification avancée. | Validation serveur, anti-rejeu, révocation, remplacement et tests matériels. |
| 5 — Intelligence, RH, expansion | P3 | Matching explicable, analyse compétences, RH avancées, mobilité/trafic, rapports, automatisations, intégrations et expansion. | Contrôles humains, protection des données et critères métier vérifiés. |

## Actions immédiates

1. Arbitrer MariaDB/MySQL et confirmer les exigences des parcours OTP/MFA et du mobile avec l'équipe backend ; ne pas interpréter l'absence du dépôt Laravel comme absence du service.
2. Aligner les contrats d'authentification et recruteur : multirôles, OTP et EDL-ID, neuf étapes du recrutement, devises et champs d'offre, créneaux et compte rendu. Les propositions et incompatibilités sont détaillées dans `docs/api/` et `EDL_MVP_GAP_ANALYSIS.md`.
3. Faire implémenter et tester Laravel dans son propre dépôt, puis relier les écrans Next.js seulement après validation des autorisations et protections serveur. Aucun second backend ni simulation NFC.
4. Concevoir le check-in entretien en premier ; distinguer la présence QR de formation et la vérification des certificats en phase 2, puis le Pass et NFC en phase 4.
5. Ajouter des tests d'intégration réels, sécurité, accessibilité, faible débit et exploitation. Le phasage précis du mobile et de chaque exigence transversale est à confirmer, sans le reporter arbitrairement en phase 5.
