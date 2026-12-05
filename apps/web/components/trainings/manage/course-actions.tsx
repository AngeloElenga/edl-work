'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Archive, Ban, CheckCheck, ImagePlus, Rocket, Trash2 } from 'lucide-react'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { mediaUrl } from '@/lib/media'
import type { ManagedCourse } from '@/lib/types/trainings'

/** Cycle de vie : publier, archiver, annuler (motif), clôturer (attestations), supprimer un brouillon. */
export function CourseActions({ course, organizationId }: { course: ManagedCourse; organizationId: string }) {
  const router = useRouter()
  const { pending, error, setError, run } = useAction()
  const [message, setMessage] = React.useState<string | null>(null)
  const [dialog, setDialog] = React.useState<'cancel' | 'delete' | 'finalize' | null>(null)
  const [reason, setReason] = React.useState('')

  const call = (path: string, body?: Record<string, unknown>, after?: () => void) => run(async () => {
    const result = await api.post<{ message?: string }>(`/manage/courses/${course.id}/${path}`, body)
    setMessage(result.message ?? null)
    setDialog(null)
    after?.()
    router.refresh()
  })

  const remove = () => run(async () => {
    await api.delete(`/manage/courses/${course.id}`)
    router.push(`/espace/organisations/${organizationId}/formations`)
    router.refresh()
  })

  const close = () => { setDialog(null); setError(null) }

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap gap-2">
        {(course.status === 'draft' || course.status === 'archived') && <Button size="xl" onClick={() => call('publish')} disabled={pending}><Rocket className="size-4" aria-hidden />Publier</Button>}
        {course.status === 'published' && <Button variant="outline" size="xl" onClick={() => call('archive')} disabled={pending}><Archive className="size-4" aria-hidden />Archiver</Button>}
        {course.format !== 'online' && course.status !== 'draft' && <Button variant="outline" size="xl" onClick={() => setDialog('finalize')}><CheckCheck className="size-4" aria-hidden />Clôturer et délivrer les attestations</Button>}
        {course.status !== 'draft' && <Button variant="outline" size="xl" onClick={() => setDialog('cancel')}><Ban className="size-4" aria-hidden />Annuler la formation</Button>}
        {course.status === 'draft' && <Button variant="outline" size="xl" onClick={() => setDialog('delete')}><Trash2 className="size-4" aria-hidden />Supprimer le brouillon</Button>}
      </div>
      {message && <Alert tone="success">{message}</Alert>}
      {error && !dialog && <Alert tone="error">{error.message}</Alert>}

      <Dialog open={dialog === 'cancel'} onClose={close} title="Annuler la formation">
        <form onSubmit={(e) => { e.preventDefault(); call('cancel', { reason }) }} className="space-y-4">
          <p className="text-sm leading-6">Les séances à venir et les inscriptions sont annulées, les inscrits sont prévenus. Les règlements déjà reçus passent en « remboursement à effectuer ». Les attestations déjà délivrées restent valables.</p>
          <Field label="Motif communiqué aux inscrits" htmlFor="cancel-reason"><Textarea id="cancel-reason" value={reason} onChange={(e) => setReason(e.target.value)} minLength={5} maxLength={500} required /></Field>
          {error && <Alert tone="error">{error.message}</Alert>}
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" size="xl" onClick={close}>Retour</Button>
            <Button type="submit" variant="destructive" size="xl" disabled={pending || reason.trim().length < 5}>{pending && <Spinner />} Annuler la formation</Button>
          </div>
        </form>
      </Dialog>

      <ConfirmDialog open={dialog === 'finalize'} title="Clôturer la formation" confirmLabel="Clôturer" pending={pending} error={error} onConfirm={() => call('finalize')} onClose={close}>
        <p>Chaque apprenant qui remplit les conditions (présence, leçons, examen) termine la formation et reçoit son attestation. Les autres restent « en cours » : vous pourrez corriger une présence et clôturer de nouveau.</p>
        <p className="mt-2 text-muted-foreground">Possible après la dernière séance.</p>
      </ConfirmDialog>

      <ConfirmDialog open={dialog === 'delete'} title="Supprimer le brouillon ?" pending={pending} error={error} onConfirm={remove} onClose={close}>
        <p>Le brouillon, son contenu et ses séances sont supprimés définitivement.</p>
      </ConfirmDialog>
    </div>
  )
}

export function CoverEditor({ course }: { course: ManagedCourse }) {
  const router = useRouter()
  const input = React.useRef<HTMLInputElement>(null)
  const { pending, error, run } = useAction()
  const cover = mediaUrl(course.cover_url)

  const upload = (file: File) => run(async () => {
    const data = new FormData()
    data.append('cover', file)
    await api.post(`/manage/courses/${course.id}/cover`, data)
    router.refresh()
  })

  const remove = () => run(async () => {
    await api.delete(`/manage/courses/${course.id}/cover`)
    router.refresh()
  })

  return (
    <div>
      <div className="aspect-[16/7] overflow-hidden rounded-lg bg-secondary">
        {cover
          // eslint-disable-next-line @next/next/no-img-element
          ? <img src={cover} alt="" className="size-full object-cover" />
          : <div className="flex size-full items-center justify-center text-primary/70"><ImagePlus size={30} /></div>}
      </div>
      <input ref={input} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={(e) => { const file = e.target.files?.[0]; if (file) upload(file); e.target.value = '' }} />
      <div className="mt-3 flex flex-wrap gap-2">
        <Button variant="outline" size="sm" onClick={() => input.current?.click()} disabled={pending}>{pending && <Spinner />}{cover ? 'Changer l’image' : 'Ajouter une image'}</Button>
        {cover && <Button variant="ghost" size="sm" onClick={remove} disabled={pending}>Retirer</Button>}
      </div>
      <p className="mt-2 text-xs text-muted-foreground">JPG, PNG ou WebP, 3 Mo au plus, au moins 400 × 200 pixels.</p>
      {error && <p role="alert" className="mt-2 text-sm text-destructive">{error.field('cover') ?? error.message}</p>}
    </div>
  )
}

export function InstructorsEditor({ course, members }: { course: ManagedCourse; members: { user_id: string; full_name: string }[] }) {
  const router = useRouter()
  const [selected, setSelected] = React.useState<string[]>((course.instructors ?? []).map((item) => item.user_id))
  const [adding, setAdding] = React.useState('')
  const { pending, error, run } = useAction()
  const [saved, setSaved] = React.useState(false)

  const save = (next: string[]) => run(async () => {
    await api.put(`/manage/courses/${course.id}/instructors`, { user_ids: next })
    setSelected(next)
    setSaved(true)
    router.refresh()
  })

  const available = members.filter((member) => !selected.includes(member.user_id))

  return (
    <div className="space-y-3">
      <ul className="space-y-2">
        {selected.length === 0 && <li className="text-sm text-muted-foreground">Aucun formateur désigné : seuls les gestionnaires gèrent la formation.</li>}
        {selected.map((id) => (
          <li key={id} className="flex items-center justify-between gap-2 rounded-lg bg-muted/60 px-3 py-2 text-sm">
            {members.find((member) => member.user_id === id)?.full_name ?? course.instructors?.find((item) => item.user_id === id)?.full_name ?? 'Membre'}
            <button type="button" onClick={() => save(selected.filter((item) => item !== id))} className="text-xs font-semibold text-destructive" disabled={pending}>Retirer</button>
          </li>
        ))}
      </ul>
      {available.length > 0 && (
        <div className="flex gap-2">
          <Select value={adding} onChange={(e) => setAdding(e.target.value)} aria-label="Ajouter un formateur" className="h-10">
            <option value="">Ajouter un membre…</option>
            {available.map((member) => <option key={member.user_id} value={member.user_id}>{member.full_name}</option>)}
          </Select>
          <Button size="lg" onClick={() => { if (adding) { save([...selected, adding]); setAdding('') } }} disabled={!adding || pending}>Ajouter</Button>
        </div>
      )}
      <p className="text-xs text-muted-foreground">Les formateurs modifient le contenu et les séances, enregistrent la présence et suivent les apprenants. Invitez d’abord la personne dans l’équipe.</p>
      {saved && !error && <p className="text-sm text-emerald-700 dark:text-emerald-300">Formateurs mis à jour.</p>}
      {error && <p role="alert" className="text-sm text-destructive">{error.message}</p>}
    </div>
  )
}
