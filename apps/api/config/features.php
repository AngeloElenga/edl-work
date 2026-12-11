<?php

/*
|--------------------------------------------------------------------------
| Interrupteurs de fonctionnalités EDL
|--------------------------------------------------------------------------
| Chaque fonctionnalité a un état :
|   off   : coupée pour tout le monde
|   pilot : ouverte seulement aux comptes pilotes choisis (et à l'équipe EDL pour tester)
|   on    : ouverte à tous
|
| Les valeurs ci-dessous sont les états par défaut. L'administration les change
| sans redéploiement (table feature_flags). Ajouter une clé ici avant de l'utiliser
| dans le code : une clé inconnue lève une erreur, pour éviter les fautes de frappe.
*/

return [

    // --- Comptes et identité (module A) ---
    'registration' => ['default' => 'on', 'module' => 'comptes', 'label' => 'Inscriptions ouvertes'],
    'login_sms_code' => ['default' => 'on', 'module' => 'comptes', 'label' => 'Connexion par code SMS ou e-mail'],
    'mfa_optional' => ['default' => 'on', 'module' => 'comptes', 'label' => 'Double authentification pour tous les comptes (toujours active pour l’équipe EDL)'],
    'public_profiles' => ['default' => 'on', 'module' => 'comptes', 'label' => 'Profils publics consultables'],
    'avatar_upload' => ['default' => 'on', 'module' => 'comptes', 'label' => 'Photo de profil'],

    // --- Modules de la plateforme ---
    'jobs' => ['default' => 'on', 'module' => 'emploi', 'label' => 'Emplois : offres et candidatures'],
    'interview_qr_checkin' => ['default' => 'on', 'module' => 'emploi', 'label' => 'Check-in d’entretien par QR code'],
    'trainings' => ['default' => 'off', 'module' => 'formation', 'label' => 'Formations : catalogue, cours, séances, attestations'],
    'training_qr_attendance' => ['default' => 'on', 'module' => 'formation', 'label' => 'Présence aux séances par QR code'],
    'services' => ['default' => 'off', 'module' => 'prestations', 'label' => 'Services : missions, devis, contrats et litiges'],
    'service_matching' => ['default' => 'on', 'module' => 'prestations', 'label' => 'Correspondance missions ↔ prestataires expliquée'],
    'mission_qr_checkin' => ['default' => 'on', 'module' => 'prestations', 'label' => 'Pointage du prestataire sur place par QR code'],
    'passport' => ['default' => 'off', 'module' => 'identité', 'label' => 'Passeport professionnel et CV intelligent'],
    'network' => ['default' => 'off', 'module' => 'réseau', 'label' => 'Réseau professionnel (publications, abonnements)'],
    'payments' => ['default' => 'off', 'module' => 'finances', 'label' => 'Paiements Mobile Money'],
    'nfc_cards' => ['default' => 'off', 'module' => 'identité', 'label' => 'Cartes NFC'],
    'hr_tools' => ['default' => 'off', 'module' => 'entreprise', 'label' => 'Outils RH des entreprises'],
    'referral' => ['default' => 'off', 'module' => 'croissance', 'label' => 'Parrainage'],

    // --- GPS et mobilité (module H) ---
    'geo_radius_search' => ['default' => 'on', 'module' => 'gps', 'label' => 'Recherche autour de moi (rayon)'],
    'geo_maps' => ['default' => 'on', 'module' => 'gps', 'label' => 'Cartes des offres et des entreprises'],
    'geo_travel_time' => ['default' => 'off', 'module' => 'gps', 'label' => 'Temps de trajet estimé'],
    'geo_traffic' => ['default' => 'off', 'module' => 'gps', 'label' => 'Trafic en temps réel et alertes de départ'],

    // --- Intelligence artificielle ---
    'ai_cv_parsing' => ['default' => 'off', 'module' => 'ia', 'label' => 'IA : lecture automatique des CV'],
    'ai_job_writing' => ['default' => 'off', 'module' => 'ia', 'label' => 'IA : aide à la rédaction des offres'],
    'ai_matching' => ['default' => 'off', 'module' => 'ia', 'label' => 'IA : correspondance candidats ↔ offres expliquée'],
    'ai_application_summary' => ['default' => 'off', 'module' => 'ia', 'label' => 'IA : résumé des candidatures pour le recruteur'],
    'ai_moderation' => ['default' => 'off', 'module' => 'ia', 'label' => 'IA : aide à la modération'],
    'ai_course_assistant' => ['default' => 'off', 'module' => 'ia', 'label' => 'IA : aide à la création de quiz'],
    'ai_mission_writing' => ['default' => 'off', 'module' => 'ia', 'label' => 'IA : aide à la rédaction des missions'],
    'ai_quote_assistant' => ['default' => 'off', 'module' => 'ia', 'label' => 'IA : aide à la rédaction des devis'],
    'ai_assistant' => ['default' => 'off', 'module' => 'ia', 'label' => 'IA : assistant de support'],

    // --- Canaux de notification ---
    'notify_sms' => ['default' => 'off', 'module' => 'notifications', 'label' => 'Envoi réel de SMS'],
    'notify_whatsapp' => ['default' => 'off', 'module' => 'notifications', 'label' => 'Messages WhatsApp Business'],
    'notify_push' => ['default' => 'off', 'module' => 'notifications', 'label' => 'Notifications push'],

    // --- Langues ---
    'lang_ln' => ['default' => 'off', 'module' => 'langues', 'label' => 'Interface en lingala'],
    'lang_en' => ['default' => 'off', 'module' => 'langues', 'label' => 'Interface en anglais'],
    'lang_sw' => ['default' => 'off', 'module' => 'langues', 'label' => 'Interface en swahili'],

];
