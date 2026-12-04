'use client'

import { useState } from 'react'
import { CircleHelp, LockKeyhole } from 'lucide-react'

const actions = [
  { value: 'review', label: 'Mettre en cours', description: 'Indiquer que le signalement est en cours d’examen.' },
  { value: 'resolve', label: 'Clôturer après traitement', description: 'Indiquer que l’examen est terminé.' },
  { value: 'dismiss', label: 'Classer sans suite', description: 'Clôturer le signalement en expliquant la décision.' },
] as const

export function AdminReportPreview() {
  const [action, setAction] = useState<(typeof actions)[number]['value'] | null>(null)
  return <section aria-labelledby="report-action-title" className="rounded-xl border border-border bg-card p-5 sm:p-6">
    <div className="flex items-start gap-3"><span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"><CircleHelp size={20}/></span><div><p className="text-xs font-bold tracking-wider text-primary">APERÇU DU PROCESSUS</p><h2 id="report-action-title" className="mt-1 text-lg font-bold">Traitement du signalement</h2></div></div>
    <p className="mt-4 text-sm leading-6 text-muted-foreground">Explorez les suites possibles pour cet exemple fictif. Aucun choix ne sera enregistré ou transmis.</p>
    <fieldset className="mt-5 flex flex-col gap-2"><legend className="mb-2 text-sm font-semibold">Choisir une action à prévisualiser</legend>{actions.map(item => <label key={item.value} className="flex cursor-pointer items-start gap-3 rounded-lg border border-border p-3 has-checked:border-primary has-checked:bg-secondary"><input type="radio" name="report-action-preview" value={item.value} checked={action === item.value} onChange={() => setAction(item.value)} className="mt-1 accent-primary"/><span><span className="block text-sm font-semibold">{item.label}</span><span className="mt-1 block text-xs leading-5 text-muted-foreground">{item.description}</span></span></label>)}</fieldset>
    {action && <div className="mt-5"><label htmlFor="report-preview-note" className="block text-sm font-semibold">{action === 'dismiss' ? 'Motif du classement' : 'Note de traitement'}</label><textarea id="report-preview-note" rows={3} maxLength={1000} placeholder="Ajouter les éléments utiles à l’examen..." className="mt-2 w-full resize-y rounded-lg border border-border bg-background px-3 py-2 text-sm leading-6 text-foreground placeholder:text-muted-foreground"/><p className="mt-2 text-xs leading-5 text-muted-foreground">Aperçu uniquement : ce texte ne sera pas conservé.</p></div>}
    <div className="mt-5 rounded-lg bg-muted p-4"><p className="flex items-center gap-2 text-sm font-semibold"><LockKeyhole size={16}/> Enregistrement indisponible</p><p className="mt-1 text-xs leading-5 text-muted-foreground">Une session autorisée, les permissions et une API Laravel sont nécessaires pour traiter réellement un signalement.</p></div><button type="button" disabled className="mt-4 w-full cursor-not-allowed rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground opacity-50">Enregistrer le traitement</button>
  </section>
}
