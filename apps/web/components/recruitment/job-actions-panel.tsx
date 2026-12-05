'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { ExternalLink, Lock, Send, Sparkles, Trash2, UsersRound } from 'lucide-react'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { ManagedJob } from '@/lib/types/recruitment'
import { JobStatusBadge } from './job-status-badge'
import { toast } from '@/lib/toast'

export function JobActionsPanel({ organizationId, job }: { organizationId: string; job: ManagedJob }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [confirm, setConfirm] = React.useState<'close' | 'delete' | null>(null)
  const base = `/espace/organisations/${organizationId}`

  const publish = () => run(async () => { await api.post(`/manage/jobs/${job.id}/publish`); toast.success('Offre publiée.'); router.refresh() })
  const doConfirm = () => run(async () => {
    if (confirm === 'close') { await api.post(`/manage/jobs/${job.id}/close`); setConfirm(null); toast.success('Offre clôturée.'); router.refresh() }
    if (confirm === 'delete') { await api.delete(`/manage/jobs/${job.id}`); setConfirm(null); toast.success('Offre supprimée.'); router.push(`${base}/offres`); router.refresh() }
  })

  return (
    <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
      <div className="flex items-center justify-between gap-3"><h2 className="text-lg font-bold">Statut</h2><JobStatusBadge status={job.status} label={job.status_label} /></div>
      {job.status === 'suspended' && <Alert tone="error" className="mt-4">Suspendue par la modération{job.moderation_reason ? ` : ${job.moderation_reason}` : '.'}</Alert>}
      {error && !confirm && <Alert tone="error" className="mt-4">{error.message}</Alert>}
      <div className="mt-5 flex flex-col gap-2">
        {job.status === 'draft' && <button type="button" onClick={publish} disabled={pending} className={primaryButton}>{pending ? <Spinner /> : <Send size={16} />} Publier l’offre</button>}
        <Link href={`${base}/offres/${job.id}/candidatures`} className="inline-flex items-center justify-center gap-2 rounded-lg border border-border px-4 py-3 text-sm font-semibold hover:bg-muted"><UsersRound size={16} />Candidatures ({job.applications_count ?? 0})</Link>
        {job.status === 'published' && <Link href={`${base}/offres/${job.id}/suggestions`} className="inline-flex items-center justify-center gap-2 rounded-lg border border-border px-4 py-3 text-sm font-semibold hover:bg-muted"><Sparkles size={16} />Candidats suggérés</Link>}
        {job.status === 'published' && <Link href={`/emplois/${job.slug}`} target="_blank" className="inline-flex items-center justify-center gap-2 rounded-lg border border-border px-4 py-3 text-sm font-semibold hover:bg-muted"><ExternalLink size={16} />Voir l’offre publiée</Link>}
        {job.status === 'published' && <button type="button" onClick={() => setConfirm('close')} className="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-semibold text-muted-foreground hover:bg-muted"><Lock size={16} />Clôturer l’offre</button>}
        {job.status === 'draft' && <button type="button" onClick={() => setConfirm('delete')} className="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-semibold text-destructive hover:bg-destructive/5"><Trash2 size={16} />Supprimer le brouillon</button>}
      </div>
      <p className="mt-4 text-xs text-muted-foreground">{job.views_count} vue{job.views_count > 1 ? 's' : ''}</p>
      <ConfirmDialog open={confirm !== null} title={confirm === 'close' ? 'Clôturer l’offre ?' : 'Supprimer le brouillon ?'} confirmLabel={confirm === 'close' ? 'Clôturer' : 'Supprimer'}
        pending={pending} error={error} onConfirm={doConfirm} onClose={() => setConfirm(null)}>
        {confirm === 'close' ? 'Elle ne recevra plus de candidatures. Les candidatures reçues restent consultables.' : 'Le brouillon sera supprimé définitivement.'}
      </ConfirmDialog>
    </section>
  )
}
