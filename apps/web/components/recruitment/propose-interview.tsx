'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { CalendarPlus, Plus, X } from 'lucide-react'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { INTERVIEW_TYPES, kinshasaDateTime } from '@/lib/jobs'
import { emptyLocation, LocationFields } from '@/components/geo/location-fields'
import type { City } from '@/lib/types/jobs'
import { toast } from '@/lib/toast'

/** Proposer 1 à 5 créneaux : le candidat en choisit un, ou en demande d'autres. */
export function ProposeInterview({ applicationId, organizationId, cities }: { applicationId: string; organizationId: string; cities: City[] }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [open, setOpen] = React.useState(false)
  const [type, setType] = React.useState('in_person')
  const [slots, setSlots] = React.useState<string[]>([''])
  const [duration, setDuration] = React.useState('45')
  const [location, setLocation] = React.useState('')
  const [place, setPlace] = React.useState(emptyLocation)
  const [videoLink, setVideoLink] = React.useState('')
  const [instructions, setInstructions] = React.useState('')

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.post<{ data: { id: string } }>(`/manage/applications/${applicationId}/interviews`, {
        type,
        slots: slots.filter(Boolean).map(kinshasaDateTime),
        duration_minutes: Number(duration),
        location: type === 'in_person' ? location || null : null,
        commune_id: type === 'in_person' && place.commune_id ? Number(place.commune_id) : null,
        video_link: type === 'video' ? videoLink || null : null,
        instructions: instructions || null,
      })
      setOpen(false)
      toast.success('Entretien proposé. Le candidat est prévenu.')
      router.push(`/espace/organisations/${organizationId}/entretiens/${body.data.id}`)
      router.refresh()
    })
  }

  const slotError = error ? Object.entries(error.errors).find(([key]) => key.startsWith('slots'))?.[1]?.[0] : undefined

  return (
    <>
      <button type="button" onClick={() => setOpen(true)} className={primaryButton}><CalendarPlus size={16} />Proposer un entretien</button>
      <Dialog open={open} onClose={() => setOpen(false)} title="Proposer un entretien">
        <form onSubmit={submit} className="space-y-4" noValidate>
          {error && !slotError && Object.keys(error.errors).length === 0 && <Alert tone="error">{error.message}</Alert>}
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field label="Type" htmlFor="type"><Select id="type" value={type} onChange={(e) => setType(e.target.value)}>{INTERVIEW_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</Select></Field>
            <Field label="Durée (minutes)" htmlFor="duration" error={error?.field('duration_minutes')}><Input id="duration" type="number" min={10} max={480} value={duration} onChange={(e) => setDuration(e.target.value)} /></Field>
          </div>
          <fieldset className="space-y-2">
            <legend className="text-sm font-semibold">Créneaux proposés (heure de Kinshasa)</legend>
            {slots.map((slot, index) => (
              <div key={index} className="flex gap-2">
                <Input type="datetime-local" value={slot} onChange={(e) => setSlots(slots.map((item, i) => (i === index ? e.target.value : item)))} aria-label={`Créneau ${index + 1}`} />
                {slots.length > 1 && <button type="button" onClick={() => setSlots(slots.filter((_, i) => i !== index))} aria-label="Retirer le créneau" className="rounded-lg p-2 text-muted-foreground hover:text-destructive"><X size={16} /></button>}
              </div>
            ))}
            {slots.length < 5 && <button type="button" onClick={() => setSlots([...slots, ''])} className="inline-flex items-center gap-1 text-sm font-semibold text-primary"><Plus size={15} />Ajouter un créneau</button>}
            {slotError && <p role="alert" className="text-sm text-destructive">{slotError}</p>}
          </fieldset>
          {type === 'in_person' && (
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <LocationFields value={place} onChange={setPlace} cities={cities} quartiers={false} locality={false} idPrefix="interview-" />
              <Field label="Adresse" htmlFor="location" error={error?.field('location')}><Input id="location" value={location} onChange={(e) => setLocation(e.target.value)} maxLength={255} /></Field>
            </div>
          )}
          {type === 'video' && (
            <Field label="Lien de visioconférence" htmlFor="video" error={error?.field('video_link')} hint="Communiqué au candidat une fois l’entretien confirmé.">
              <Input id="video" type="url" value={videoLink} onChange={(e) => setVideoLink(e.target.value)} placeholder="https://meet.google.com/…" />
            </Field>
          )}
          <Field label="Consignes (facultatif)" htmlFor="instructions" error={error?.field('instructions')}><Textarea id="instructions" value={instructions} onChange={(e) => setInstructions(e.target.value)} rows={3} maxLength={2000} placeholder="Documents à apporter, personne à demander à l’accueil…" /></Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" size="xl" onClick={() => setOpen(false)}>Annuler</Button>
            <Button type="submit" size="xl" disabled={pending || !slots.some(Boolean)}>{pending && <Spinner />} Envoyer au candidat</Button>
          </div>
        </form>
      </Dialog>
    </>
  )
}
