'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Download, FileText, Star, Trash2, Upload } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDate } from '@/lib/format'
import type { Resume } from '@/lib/types/applications'
import { useSession } from '@/components/providers/session-provider'
import { ConfirmDialog } from './confirm-dialog'
import { ResumeReader } from './resume-reader'
import { primaryButton } from './ui'
import { toast } from '@/lib/toast'

const size = (bytes: number) => (bytes > 1024 * 1024 ? `${(bytes / 1024 / 1024).toFixed(1)} Mo` : `${Math.round(bytes / 1024)} Ko`)

export function ResumeManager({ resumes }: { resumes: Resume[] }) {
  const router = useRouter()
  const { enabled } = useSession()
  const input = React.useRef<HTMLInputElement>(null)
  const upload = useAction()
  const action = useAction()
  const [deleting, setDeleting] = React.useState<Resume | null>(null)

  const send = (file: File) => upload.run(async () => {
    const form = new FormData()
    form.append('file', file)
    form.append('title', file.name.replace(/\.[^.]+$/, '').slice(0, 100))
    await api.post('/me/resumes', form)
    toast.success('CV ajouté.')
    router.refresh()
  })

  const makeDefault = (resume: Resume) => action.run(async () => {
    await api.post(`/me/resumes/${resume.id}/default`)
    toast.success('CV principal mis à jour.')
    router.refresh()
  })

  const confirmDelete = () => action.run(async () => {
    await api.delete(`/me/resumes/${deleting!.id}`)
    toast.success('CV supprimé.')
    setDeleting(null)
    router.refresh()
  })

  return (
    <section className="max-w-4xl rounded-xl border border-border bg-card p-5 sm:p-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold">Mes CV</h2>
          <p className="mt-1 text-sm text-muted-foreground">PDF ou Word, 5 Mo maximum, 5 CV au plus. Ils restent privés.</p>
        </div>
        <input ref={input} type="file" accept=".pdf,.doc,.docx" className="sr-only" onChange={(e) => { const file = e.target.files?.[0]; if (file) send(file); e.target.value = '' }} />
        <button type="button" onClick={() => input.current?.click()} disabled={upload.pending || resumes.length >= 5} className={primaryButton}>
          {upload.pending ? <Spinner /> : <Upload size={16} />} Ajouter un CV
        </button>
      </div>
      {upload.error && <Alert tone="error" className="mt-4">{upload.error.field('file') ?? upload.error.message}</Alert>}
      {action.error && !deleting && <Alert tone="error" className="mt-4">{action.error.message}</Alert>}

      <ul className="mt-5 flex flex-col gap-3">
        {resumes.length === 0 && (
          <li className="rounded-lg bg-muted p-6 text-center">
            <FileText className="mx-auto text-primary" size={26} />
            <p className="mt-3 font-semibold">Aucun CV pour l’instant</p>
            <p className="mt-1 text-sm text-muted-foreground">Ajoutez votre CV pour postuler plus vite.</p>
          </li>
        )}
        {resumes.map((resume) => (
          <li key={resume.id} className="flex flex-wrap items-center gap-3 rounded-lg border border-border p-4">
            <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"><FileText size={18} /></span>
            <div className="min-w-0 flex-1">
              <p className="truncate text-sm font-bold">{resume.title ?? resume.original_name}{resume.is_default && <span className="ml-2 rounded-md bg-secondary px-2 py-0.5 text-xs font-semibold text-primary">Par défaut</span>}</p>
              <p className="mt-1 text-xs text-muted-foreground">{resume.original_name} · {size(resume.size)} · ajouté le {formatDate(resume.uploaded_at)}</p>
            </div>
            <div className="flex flex-wrap items-center justify-end gap-1">
              {enabled('ai_cv_parsing') && /\.(pdf|docx)$/i.test(resume.original_name) && <ResumeReader resumeId={resume.id} />}
              {!resume.is_default && <button type="button" onClick={() => makeDefault(resume)} title="Utiliser par défaut" aria-label="Utiliser par défaut" className="rounded-lg p-2 text-muted-foreground hover:bg-muted hover:text-primary"><Star size={16} /></button>}
              <a href={`/bff/me/resumes/${resume.id}`} title="Télécharger" aria-label="Télécharger" className="rounded-lg p-2 text-muted-foreground hover:bg-muted hover:text-primary"><Download size={16} /></a>
              <button type="button" onClick={() => { action.setError(null); setDeleting(resume) }} title="Supprimer" aria-label="Supprimer" className="rounded-lg p-2 text-muted-foreground hover:bg-destructive/5 hover:text-destructive"><Trash2 size={16} /></button>
            </div>
          </li>
        ))}
      </ul>

      <ConfirmDialog open={deleting !== null} title="Supprimer ce CV ?" pending={action.pending} error={action.error} onConfirm={confirmDelete} onClose={() => setDeleting(null)}>
        « {deleting?.title ?? deleting?.original_name} » sera supprimé définitivement. Un CV joint à une candidature en cours ne peut pas être supprimé.
      </ConfirmDialog>
    </section>
  )
}
