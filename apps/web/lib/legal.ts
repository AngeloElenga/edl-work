/**
 * Textes légaux. Version alignée sur config/edl.php (legal.terms_version / privacy_version) :
 * à chaque changement, augmenter la version des deux côtés pour redemander le consentement.
 * Ces textes doivent être relus par un juriste avant le lancement public.
 */
export type LegalDoc = { title: string; version: string; sections: { heading: string; paragraphs: string[] }[] }

export const LEGAL_DOCS: Record<string, LegalDoc> = {
  conditions: {
    title: 'Conditions d’utilisation',
    version: '2026-12',
    sections: [
      { heading: 'Objet', paragraphs: ['La plateforme, éditée par Electronic Digital Lab, met en relation des personnes et des organisations pour l’emploi, la formation et les prestations de services en République démocratique du Congo. Ces conditions s’appliquent à l’ensemble de la plateforme, accessible avec un seul compte.'] },
      { heading: 'Votre compte', paragraphs: ['Vous vous inscrivez avec un numéro de téléphone ou une adresse e-mail que vous vérifiez par un code. Vous êtes responsable de la confidentialité de vos accès et des informations que vous publiez, qui doivent être exactes.', 'Un compte est personnel. Vous pouvez gérer vos appareils connectés et fermer les sessions à distance depuis votre espace.'] },
      { heading: 'Règles de conduite', paragraphs: ['Il est interdit de publier de fausses offres ou de faux profils, de demander de l’argent à un candidat pour postuler ou passer un entretien, de harceler ou de discriminer. Tout contenu de ce type peut être signalé à notre équipe.', 'Notre équipe peut retirer un contenu, suspendre une offre ou un compte qui ne respecte pas ces règles. Chaque décision est motivée et enregistrée.'] },
      { heading: 'Organisations et vérification', paragraphs: ['Les organisations peuvent demander une vérification en fournissant des justificatifs. Le badge de vérification signifie que les documents ont été contrôlés à la date indiquée ; il ne garantit pas la qualité d’une offre ou d’une prestation.'] },
      { heading: 'Responsabilité', paragraphs: ['Electronic Digital Lab met en œuvre les moyens raisonnables pour assurer la disponibilité et la sécurité du service. Les relations de travail, de formation ou de prestation conclues via la plateforme engagent les parties concernées.'] },
    ],
  },
  confidentialite: {
    title: 'Politique de confidentialité',
    version: '2026-12',
    sections: [
      { heading: 'Données collectées', paragraphs: ['Identité, coordonnées vérifiées, profil professionnel (expériences, études, compétences), CV, candidatures, localisation lorsque vous l’autorisez, et journaux de connexion pour la sécurité du compte.'] },
      { heading: 'Utilisation', paragraphs: ['Vos données servent à faire fonctionner la plateforme : candidatures, entretiens, notifications, vérifications et sécurité. Les communications commerciales ne sont envoyées qu’avec votre accord, que vous pouvez retirer à tout moment.'] },
      { heading: 'Qui voit vos informations', paragraphs: ['Vous choisissez la visibilité de votre profil. Vos CV et les justificatifs des organisations sont stockés de façon privée et ne sont transmis qu’aux personnes autorisées (recruteur de l’offre, agent de vérification).', 'Les numéros légaux des organisations (RCCM, ID NAT, NIF) ne sont jamais publiés.'] },
      { heading: 'Sécurité', paragraphs: ['Mots de passe chiffrés, codes à usage unique, double authentification possible pour tous et obligatoire pour l’équipe d’administration, journal d’audit des actions sensibles.'] },
      { heading: 'Vos droits', paragraphs: ['Vous pouvez consulter et modifier vos informations depuis votre espace, retirer vos consentements et demander la suppression de votre compte.'] },
    ],
  },
}
