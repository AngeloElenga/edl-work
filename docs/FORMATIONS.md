# Formations (Module D)

Interrupteurs : `trainings` (module, fermé par défaut), `training_qr_attendance` (présence par QR, ouvert), `ai_course_assistant` (quiz proposés par l'IA, fermé).

## Modèle

| Table | Rôle |
|---|---|
| course_categories | 19 catégories (seeder `CourseCategorySeeder`) |
| courses | Formation d'une organisation : modalité (`online`, `in_person`, `blended`), visibilité (`public`, `internal`), niveau, langue, prix (USD/CDF, null = gratuite), places, date limite, type d'attestation, note de réussite, présence minimale, statut (`draft`, `published`, `archived`, `suspended`) |
| course_skill, course_instructors | Compétences enseignées ; formateurs (membres de l'organisation) |
| course_sections, lessons | Programme : parties et leçons (`video` par lien, `document` privé, `text`, `link`, `quiz`), aperçu gratuit, examen final |
| quiz_questions | Choix unique ou multiple, bonnes réponses jamais envoyées à l'apprenant |
| course_sessions | Séances datées : présentiel (ville → commune → quartier, adresse, GPS) ou classe virtuelle (lien réservé aux inscrits) |
| enrollments | Inscription : statut (`pending_payment`, `active`, `completed`, `cancelled`), règlement (`free`, `pending`, `paid`, `waived`, `refund_due`, `refunded`), progression, note finale, affectation interne et échéance |
| lesson_progress, quiz_attempts | Leçons terminées, meilleures notes, tentatives |
| session_attendances | Présence par séance : QR ou saisie manuelle, auteur |
| certificates | Attestation : code `ATT-XXXX-XXXX`, copies figées (titulaire, formation, organisme), résultat, révocation motivée |
| course_reviews, saved_courses | Avis (masquables par la modération), favoris |

## Règles

- **Rôles** : gestion complète (réglages, publication, règlements, attestations) = rôle recruteur et plus dans l'organisation ; formateurs désignés = contenu, séances, présence, suivi.
- **Publication** : au moins une leçon (en ligne ou mixte), une séance à venir (présentiel ou mixte), un quiz pour une attestation de réussite.
- **Inscription** : places verrouillées en base (pas de dépassement), date limite, formation interne réservée aux membres, comptes de l'équipe refusés.
- **Paiement** : aucun paiement en ligne avant le module Finances (validation juridique et partenaire). Formation payante → « en attente de paiement » ; l'organisme confirme le règlement reçu (référence facultative), ou offre l'inscription (motif). Annulation après règlement → « remboursement à effectuer », puis « remboursée » quand l'organisme l'a fait. Tout est journalisé.
- **Quiz** : correction serveur ; note = points obtenus / total ; corrections affichées pour les quiz d'entraînement, jamais pour l'examen final ; nombre de tentatives limitable.
- **Présence** : QR de l'apprenant (jeton signé, 2 minutes, d'une heure avant le début à la fin de la séance), scanné par un formateur ; double scan refusé ; saisie manuelle possible à partir du début de la séance.
- **Attestations (§D.8)** :
  - participation : présence ≥ seuil sur les séances tenues ;
  - fin de formation : toutes les leçons (et la présence, s'il y a des séances) ;
  - réussite : fin de formation + examen final (ou moyenne des quiz) ≥ note de réussite.
  - En ligne : délivrée automatiquement à la fin. Avec séances : l'organisme clôture après la dernière séance (`finalize`).
  - Vérification publique `GET /certificates/{code}` (code saisi avec ou sans tirets) ; révocation motivée, visible à la vérification. Mention : délivrée par l'organisme, pas un diplôme d'État.
- **Annulation d'une séance ou de la formation** : inscrits prévenus ; formation annulée = inscriptions annulées, règlements reçus à rembourser.
- **Rappels** : `php artisan trainings:remind` (planifié toutes les 15 min), une fois, dans les 24 h avant la séance.
- **Recommandations** : compétences demandées par les offres sauvegardées ou postulées que la personne n'a pas → formations qui les enseignent, avec l'explication.

## API

Public (`feature:trainings`) : `GET /courses` (q, category_id, format, level, price=free|paid, city_id, certificate, organization, sort=recent|rating|upcoming), `GET /course-categories`, `GET /courses/{slug}`, `GET /courses/{slug}/reviews`, `GET /courses/{slug}/lessons/{id}/preview` (+ `/file`). Toujours ouvert : `GET /certificates/{code}`.

Apprenant : `POST /courses/{id}/enroll`, `POST|DELETE /courses/{id}/save`, `GET /me/saved-courses`, `GET /me/course-suggestions`, `GET /me/certificates`, `GET /me/enrollments?state=active|completed|all`, `GET /me/enrollments/{id}`, `POST …/cancel`, `PUT …/review`, `GET …/lessons/{id}` (+ `/file`), `POST …/lessons/{id}/complete`, `POST …/lessons/{id}/attempts` (`answers: {question_id: [indices]}`), `GET …/sessions/{id}/qr`.

Organisme : `GET|POST /organizations/{id}/courses`, `GET /organizations/{id}/training-stats`, `GET|PUT|DELETE /manage/courses/{id}`, `POST …/publish|archive|cancel|finalize`, `POST|DELETE …/cover`, `PUT …/instructors`, `GET …/stats`, `GET …/content`, `POST …/sections`, `POST …/lessons`, `PUT …/order`, `GET|POST …/sessions`, `GET …/learners`, `POST …/assignments` ; `PUT|DELETE /manage/sections/{id}` ; `PUT|DELETE /manage/lessons/{id}`, `GET|POST|DELETE …/file`, `PUT …/questions`, `POST …/ai-quiz` ; `POST /manage/sessions/check-in`, `PUT /manage/sessions/{id}`, `POST …/cancel`, `GET|POST …/attendance` ; `GET /manage/enrollments/{id}`, `POST …/confirm-payment|waive|refunded|cancel|certificate` ; `POST /manage/certificates/{code}/revoke`.

Administration (`content.moderate`) : `GET /admin/courses`, `POST /admin/courses/{id}/suspend|restore`, `POST /admin/course-reviews/{id}/visibility`.
