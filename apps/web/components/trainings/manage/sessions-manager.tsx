'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { ClipboardCheck, Pencil, Plus } from 'lucide-react'
import { LocationFields, locationFrom, locationPayload } from '@/components/geo/location-fields'
import { SessionList } from '@/components/trainings/session-list'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { kinshasaDateTime } from '@/lib/jobs'
import type { City } from '@/lib/types/jobs'
import type { CourseSession } from '@/lib/types/trainings'
import { toast } from '@/lib/toast'

/** « 2026-12-20T09:00:00+01:00 » → valeur d'un champ datetime-local à l'heure de Kinshasa. */
function toLocal(value: string): string {
  const date = new Date(new Date(value).getTime() + 3_600_000)
  return date.toISOString().slice(0, 16)
}

export function SessionsManager({ courseId, sessions, cities, base, canEdit }: { courseId: string; sessions: CourseSession[]; cities: City[]; base: string; canEdit: boolean }) {
  const [editing, setEditing] = React.useState<CourseSession | 'new' | null>(null)
  const [cancelling, setCancelling] = React.useState<CourseSession | null>(null)

  return (
    <div className="space-y-5">
      {canEdit && <Button size="xl" onClick={() => setEditing('new')}><Plus className="size-4" aria-hidden />Ajouter une séance</Button>}
      <SessionList
        sessions={sessions}
        extra={(session) => (
          <div className="mt-3 flex flex-wrap items-center gap-3 text-sm">
            {session.status !== 'cancelled' && <Link href={`${base}/${session.id}`} className="inline-flex items-center gap-1.5 font-semibold text-primary"><ClipboardCheck size={15} />Liste d’appel{session.attendance_count !== undefined ? ` (${session.attendance_count} présent·e·s)` : ''}</Link>}
            {session.meeting_url && session.status === 'scheduled' && <a href={session.meeting_url} target="_blank" rel="noopener noreferrer" className="font-semibold text-primary">Lien de la classe virtuelle</a>}
            {canEdit && session.status === 'scheduled' && (
              <>
                <button type="button" onClick={() => setEditing(session)} className="inline-flex items-center gap-1 font-semibold text-primary"><Pencil size={14} />Modifier</button>
                <button type="button" onClick={() => setCancelling(session)} className="font-semibold text-destructive">Annuler la séance</button>
              </>
            )}
          </div>
        )}
      />
      {editing && <SessionDialog courseId={courseId} session={editing === 'new' ? null : editing} cities={cities} onClose={() => setEditing(null)} />}
      {cancelling && <CancelSessionDialog session={cancelling} onClose={() => setCancelling(null)} />}
    </div>
  )
}

function SessionDialog({ courseId, session, cities, onClose }: { courseId: string; session: CourseSession | null; cities: City[]; onClose: () => void }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [form, setForm] = React.useState({
    title: session?.title ?? '',
    starts_at: session ? toLocal(session.starts_at) : '',
    ends_at: session ? toLocal(session.ends_at) : '',
    mode: session?.mode ?? 'in_person',
    meeting_url: session?.meeting_url ?? '',
    address: session?.location.address ?? '',
  })
  const [location, setLocation] = React.useState(() => locationFrom(session ? { ...session.location, quartier_name: session.location.quartier_id ? null : session.location.quartier_name } : {}))
  const set = (name: keyof typeof form) => (event: React.ChangeEvent<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>) => setForm((current) => ({ ...current, [name]: event.target.value }))

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    const online = form.mode === 'online'
    const body = {
      title: form.title || null,
      starts_at: form.starts_at ? kinshasaDateTime(form.starts_at) : null,
      ends_at: form.ends_at ? kinshasaDateTime(form.ends_at) : null,
      mode: form.mode,
      meeting_url: online ? form.meeting_url || null : null,
      address: online ? null : form.address || null,
      ...(online ? { city_id: null, locality: null, commune_id: null, quartier_id: null, quartier_name: null } : locationPayload(location)),
    }
    run(async () => {
      if (session) await api.put(`/manage/sessions/${session.id}`, body)
      else await api.post(`/manage/courses/${courseId}/sessions`, body)
      toast.success(session ? 'Séance modifiée. Les inscrits sont prévenus.' : 'Séance programmée.')
      onClose()
      router.refresh()
    })
  }

  const err = (name: string) => error?.field(name)

  return (
    <Dialog open onClose={onClose} title={session ? 'Modifier la séance' : 'Nouvelle séance'} className="w-[min(100%-2rem,680px)]">
      <form onSubmit={submit} className="space-y-4" noValidate>
        {error && <Alert tone="error">{Object.keys(error.errors).length ? 'Certains champs sont à corriger.' : error.message}</Alert>}
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Field label="Titre (facultatif)" htmlFor="session-title" error={err('title')} className="sm:col-span-2"><Input {...fieldProps('session-title', err('title'))} value={form.title} onChange={set('title')} maxLength={150} placeholder="Ex. Jour 1 — Les bases" /></Field>
          <Field label="Début (heure de Kinshasa)" htmlFor="session-start" error={err('starts_at')}><Input {...fieldProps('session-start', err('starts_at'))} type="datetime-local" value={form.starts_at} onChange={set('starts_at')} /></Field>
          <Field label="Fin" htmlFor="session-end" error={err('ends_at')}><Input {...fieldProps('session-end', err('ends_at'))} type="datetime-local" value={form.ends_at} onChange={set('ends_at')} /></Field>
          <Field label="Modalité" htmlFor="session-mode" error={err('mode')} className="sm:col-span-2">
            <Select {...fieldProps('session-mode', err('mode'))} value={form.mode} onChange={set('mode')}>
              <option value="in_person">En présentiel</option>
              <option value="online">Classe virtuelle</option>
            </Select>
          </Field>
          {form.mode === 'online' ? (
            <Field label="Lien de la classe virtuelle" htmlFor="session-url" error={err('meeting_url')} hint="Google Meet, Zoom, Teams, Jitsi… Communiqué aux seuls inscrits." className="sm:col-span-2">
              <Input {...fieldProps('session-url', err('meeting_url'))} type="url" value={form.meeting_url} onChange={set('meeting_url')} placeholder="https://" />
            </Field>
          ) : (
            <>
              <LocationFields value={location} onChange={setLocation} cities={cities} error={err} idPrefix="session-" required />
              <Field label="Adresse" htmlFor="session-address" error={err('address')} className="sm:col-span-2"><Textarea {...fieldProps('session-address', err('address'))} value={form.address} onChange={set('address')} rows={2} maxLength={255} placeholder="N°, avenue, repère, salle" /></Field>
            </>
          )}
        </div>
        <div className="flex justify-end gap-2">
          <Button type="button" variant="outline" size="xl" onClick={onClose}>Annuler</Button>
          <Button type="submit" size="xl" disabled={pending}>{pending && <Spinner />} Enregistrer</Button>
        </div>
      </form>
    </Dialog>
  )
}

function CancelSessionDialog({ session, onClose }: { session: CourseSession; onClose: () => void }) {
  const router = useRouter()
  const [reason, setReason] = React.useState('')
  const { pending, error, run } = useAction()

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.post(`/manage/sessions/${session.id}/cancel`, { reason })
      toast.success('Séance annulée. Les inscrits sont prévenus.')
      onClose()
      router.refresh()
    })
  }

  return (
    <Dialog open onClose={onClose} title="Annuler la séance">
      <form onSubmit={submit} className="space-y-4">
        <p className="text-sm">Les inscrits sont prévenus avec le motif.</p>
        <Field label="Motif" htmlFor="session-cancel"><Textarea id="session-cancel" value={reason} onChange={(e) => setReason(e.target.value)} minLength={5} maxLength={500} required /></Field>
        {error && <Alert tone="error">{error.message}</Alert>}
        <div className="flex justify-end gap-2">
          <Button type="button" variant="outline" size="xl" onClick={onClose}>Retour</Button>
          <Button type="submit" variant="destructive" size="xl" disabled={pending || reason.trim().length < 5}>{pending && <Spinner />} Annuler la séance</Button>
        </div>
      </form>
    </Dialog>
  )
}
