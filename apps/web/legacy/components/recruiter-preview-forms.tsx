'use client'

import { useState } from 'react'
import { recruitmentStatuses, recruiterApplications, type RecruitmentStatus } from '@/lib/recruiter-demo'

const field = 'w-full min-w-0 rounded-lg border border-border bg-card px-3 py-2.5 text-sm font-normal text-foreground'
const disabledButton = 'w-fit cursor-not-allowed rounded-lg bg-muted px-4 py-3 text-sm font-semibold text-muted-foreground'
const label = 'flex flex-col gap-2 text-sm font-semibold'

export function CompanyForm({ create = false }: { create?: boolean }) {
  return <form className="mt-5 flex flex-col gap-4" onSubmit={event => event.preventDefault()}><p className="text-sm leading-6 text-muted-foreground">Préparez les informations de votre entreprise. Cet aperçu ne conserve aucune saisie.</p>{[['Nom de l’entreprise', create ? '' : 'Entreprise Exemple'], ['Secteur', create ? '' : 'Services numériques'], ['Localisation', create ? '' : 'Kinshasa, RDC'], ['Adresse', ''], ['Téléphone de contact', ''], ['Adresse e-mail de contact', ''], ['Effectif', ''], ['Départements', ''], ['Numéro d’identification légal', ''], ['Site internet', '']].map(([name, value]) => <label key={name} className={label}>{name}<input className={field} defaultValue={value}/></label>)}<label className={label}>Présentation<textarea className={field} rows={4} defaultValue={create ? '' : 'Entreprise fictive engagée dans le développement de solutions numériques et la valorisation des talents locaux.'}/></label><label className={label}>Logo<input type="file" accept="image/*" className={field}/></label><label className={label}>Justificatif d’entreprise<input type="file" accept=".pdf,image/*" className={field}/></label><p className="text-sm leading-6 text-muted-foreground">Aucun fichier n’est envoyé. La vérification de l’entreprise nécessite un traitement autorisé.</p><button disabled className={disabledButton}>Enregistrer le profil</button><p className="text-sm leading-6 text-muted-foreground">L’enregistrement nécessite la connexion à Laravel et les autorisations appropriées.</p></form>
}

export function ApplicationStatusPreview({ status }: { status: RecruitmentStatus }) {
  const [selected, setSelected] = useState(status)
  return <div className="mt-4"><label className={label}>Statut de la candidature<select value={selected} onChange={event => setSelected(event.target.value as RecruitmentStatus)} className={field}>{recruitmentStatuses.map(item => <option key={item}>{item}</option>)}</select></label><p className="mt-3 text-sm leading-6 text-muted-foreground">Sélection temporaire uniquement. Le statut réel ne sera pas modifié.</p><button disabled className={`${disabledButton} mt-3`}>Enregistrer le statut</button></div>
}

export function InterviewForm({ candidate }: { candidate?: string }) {
  return <form className="mt-4 flex flex-col gap-4" onSubmit={event => event.preventDefault()}><p className="text-sm leading-6 text-muted-foreground">Préparez un entretien{candidate ? ` avec ${candidate}` : ''}. Aucune invitation ne sera envoyée et les champs ne seront pas conservés.</p>{!candidate && <label className={label}>Candidat<select className={field} defaultValue=""><option value="">Choisir un candidat fictif</option>{recruiterApplications.map(app => <option key={app.id} value={app.id}>{app.name} — {app.role}</option>)}</select></label>}<label className={label}>Date et heure<input type="datetime-local" className={field}/></label><label className={label}>Modalité<select className={field} defaultValue=""><option value="">Choisir une modalité</option><option>En personne</option><option>Visioconférence</option><option>Téléphone</option></select></label><label className={label}>Lieu ou lien<input className={field} placeholder="Adresse ou lien de réunion"/></label><label className={label}>Message au candidat<textarea className={field} rows={3} placeholder="Informations utiles pour l’entretien"/></label><button disabled className={disabledButton}>Planifier l’entretien</button><p className="text-sm leading-6 text-muted-foreground">La planification sera disponible après connexion à Laravel.</p></form>
}

export function TeamInviteForm() {
  return <form className="mt-4 flex flex-col gap-4" onSubmit={event => event.preventDefault()}><p className="text-sm leading-6 text-muted-foreground">Préparez une invitation. Aucune invitation ne sera envoyée et les informations saisies ne seront pas conservées.</p><label className={label}>Adresse e-mail<input type="email" className={field} placeholder="nom@entreprise.com"/></label><label className={label}>Rôle<select className={field} defaultValue="recruiter"><option value="recruiter">Recruteur</option><option value="recruitment_manager">Responsable recrutement</option></select></label><button disabled className={disabledButton}>Envoyer l’invitation</button><p className="text-sm leading-6 text-muted-foreground">Les invitations et les droits d’équipe nécessitent Laravel.</p></form>
}

export function AccountSettingsForm() {
  return <form className="mt-4 flex flex-col gap-4" onSubmit={event => event.preventDefault()}><p className="text-sm leading-6 text-muted-foreground">Aperçu uniquement : les champs ne sont pas liés à un compte et ne seront pas conservés.</p><label className={label}>Nom complet<input className={field} placeholder="Votre nom" autoComplete="name"/></label><label className={label}>Adresse e-mail<input type="email" className={field} placeholder="nom@entreprise.com" autoComplete="email"/></label><button disabled className={disabledButton}>Enregistrer le compte</button><p className="text-sm leading-6 text-muted-foreground">La modification du compte nécessite une authentification auprès de Laravel.</p></form>
}

export function NotificationPreferences() {
  return <div className="mt-4"><p className="text-sm leading-6 text-muted-foreground">Essayez les préférences ci-dessous : vos choix ne seront pas enregistrés.</p><div className="mt-4 flex flex-col gap-4">{['Nouvelles candidatures', 'Rappels d’entretien', 'Actualités de la plateforme'].map(name => <label key={name} className="flex items-center gap-3 text-sm"><input type="checkbox" className="size-4 accent-primary"/> {name}</label>)}</div><button disabled className={`${disabledButton} mt-5`}>Enregistrer les préférences</button><p className="mt-3 text-sm leading-6 text-muted-foreground">Les préférences seront gérées par Laravel.</p></div>
}
