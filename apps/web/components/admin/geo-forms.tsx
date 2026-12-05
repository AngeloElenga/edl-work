'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { Province } from '@/lib/types/jobs'
import type { Quartier } from '@/lib/types/profile'

const coordinates = (latitude: string, longitude: string) => ({
  latitude: latitude.trim() === '' ? null : Number(latitude.replace(',', '.')),
  longitude: longitude.trim() === '' ? null : Number(longitude.replace(',', '.')),
})

/** Ajout d'une ville ou d'une cité absente du référentiel. */
export function AddCityForm({ provinces }: { provinces: Province[] }) {
  const router = useRouter()
  const action = useAction()
  const [form, setForm] = React.useState({ province_id: '', name: '', kind: 'cite', latitude: '', longitude: '' })
  const [done, setDone] = React.useState<string | null>(null)
  const err = (name: string) => action.error?.field(name)
  const set = (name: keyof typeof form) => (event: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => setForm({ ...form, [name]: event.target.value })

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    setDone(null)
    action.run(async () => {
      await api.post('/admin/geo/cities', { province_id: Number(form.province_id), name: form.name.trim(), kind: form.kind, ...coordinates(form.latitude, form.longitude) })
      setDone(`${form.name.trim()} a été ajoutée.`)
      setForm({ province_id: form.province_id, name: '', kind: 'cite', latitude: '', longitude: '' })
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="space-y-4">
      {action.error && Object.keys(action.error.errors).length === 0 && <Alert tone="error">{action.error.message}</Alert>}
      {done && <Alert tone="success">{done}</Alert>}
      <div className="grid gap-4 sm:grid-cols-2">
        <Field label="Province" htmlFor="province_id" error={err('province_id')}>
          <Select {...fieldProps('province_id', err('province_id'))} value={form.province_id} onChange={set('province_id')} required>
            <option value="">Choisir</option>
            {provinces.map((province) => <option key={province.id} value={province.id}>{province.name}</option>)}
          </Select>
        </Field>
        <Field label="Nom" htmlFor="name" error={err('name')}><Input {...fieldProps('name', err('name'))} value={form.name} onChange={set('name')} maxLength={100} required /></Field>
        <Field label="Statut" htmlFor="kind" error={err('kind')}>
          <Select {...fieldProps('kind', err('kind'))} value={form.kind} onChange={set('kind')}>
            <option value="cite">Cité ou localité</option>
            <option value="ville">Ville (entité administrative)</option>
          </Select>
        </Field>
        <div className="grid grid-cols-2 gap-2">
          <Field label="Latitude" htmlFor="latitude" error={err('latitude')}><Input {...fieldProps('latitude', err('latitude'))} value={form.latitude} onChange={set('latitude')} inputMode="decimal" placeholder="-5.3" /></Field>
          <Field label="Longitude" htmlFor="longitude" error={err('longitude')}><Input {...fieldProps('longitude', err('longitude'))} value={form.longitude} onChange={set('longitude')} inputMode="decimal" placeholder="14.8" /></Field>
        </div>
      </div>
      <p className="text-xs text-muted-foreground">Les coordonnées du centre-ville servent au calcul des distances entre villes. Facultatives.</p>
      <button className={primaryButton} disabled={action.pending}>{action.pending ? 'Ajout…' : 'Ajouter'}</button>
    </form>
  )
}

/** Ajout d'une commune à une ville. */
export function AddCommuneForm({ cityId }: { cityId: number }) {
  const router = useRouter()
  const action = useAction()
  const [name, setName] = React.useState('')
  const [district, setDistrict] = React.useState('')

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    action.run(async () => {
      await api.post(`/admin/geo/cities/${cityId}/communes`, { name: name.trim(), district: district.trim() || null })
      setName('')
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="flex flex-wrap items-end gap-2">
      <Field label="Nouvelle commune" htmlFor="commune-name" error={action.error?.field('name') ?? (action.error && Object.keys(action.error.errors).length === 0 ? action.error.message : undefined)} className="min-w-52 flex-1">
        <Input id="commune-name" value={name} onChange={(e) => setName(e.target.value)} maxLength={100} required />
      </Field>
      <Field label="District (facultatif)" htmlFor="commune-district" className="w-48">
        <Input id="commune-district" value={district} onChange={(e) => setDistrict(e.target.value)} maxLength={50} />
      </Field>
      <button className={primaryButton} disabled={action.pending}>Ajouter</button>
    </form>
  )
}

/** Quartiers d'une commune : liste, correction d'un nom, ajout groupé (un par ligne). */
export function QuartiersEditor({ communeId, communeName }: { communeId: number; communeName: string }) {
  const router = useRouter()
  const [open, setOpen] = React.useState(false)
  const [quartiers, setQuartiers] = React.useState<Quartier[] | null>(null)
  const [names, setNames] = React.useState('')
  const [message, setMessage] = React.useState<string | null>(null)
  const [editing, setEditing] = React.useState<{ id: number; name: string } | null>(null)
  const action = useAction()

  const load = React.useCallback(() => {
    api.get<{ data: Quartier[] }>(`/geo/communes/${communeId}/quartiers`).then((body) => setQuartiers(body.data)).catch(() => setQuartiers([]))
  }, [communeId])

  React.useEffect(() => { if (open && quartiers === null) load() }, [open, quartiers, load])

  const add = (event: React.FormEvent) => {
    event.preventDefault()
    const list = names.split('\n').map((line) => line.trim()).filter(Boolean)
    if (!list.length) return
    action.run(async () => {
      const body = await api.post<{ message: string }>(`/admin/geo/communes/${communeId}/quartiers`, { names: list })
      setMessage(body.message)
      setNames('')
      load()
      router.refresh()
    })
  }

  const rename = (event: React.FormEvent) => {
    event.preventDefault()
    if (!editing) return
    action.run(async () => {
      await api.put(`/admin/geo/quartiers/${editing.id}`, { name: editing.name.trim() })
      setEditing(null)
      load()
    })
  }

  return (
    <div>
      <button type="button" onClick={() => setOpen(!open)} className="text-sm font-semibold text-primary hover:underline" aria-expanded={open}>
        {open ? 'Masquer les quartiers' : 'Gérer les quartiers'}
      </button>
      {open && (
        <div className="mt-3 space-y-4 rounded-lg border border-border bg-muted/40 p-4">
          {action.error && <Alert tone="error">{action.error.field('name') ?? action.error.field('names') ?? action.error.message}</Alert>}
          {message && <Alert tone="success">{message}</Alert>}
          {quartiers === null ? (
            <p className="text-sm text-muted-foreground">Chargement…</p>
          ) : quartiers.length === 0 ? (
            <p className="text-sm text-muted-foreground">Aucun quartier enregistré pour {communeName}. Les habitants peuvent saisir le leur librement.</p>
          ) : (
            <ul className="flex flex-wrap gap-1.5">
              {quartiers.map((quartier) => (
                <li key={quartier.id}>
                  {editing?.id === quartier.id ? (
                    <form onSubmit={rename} className="flex gap-1">
                      <Input aria-label="Nouveau nom" value={editing.name} onChange={(e) => setEditing({ ...editing, name: e.target.value })} className="h-8 w-44" maxLength={150} autoFocus />
                      <button className="rounded-md bg-primary px-2 text-xs font-semibold text-primary-foreground">OK</button>
                      <button type="button" onClick={() => setEditing(null)} className="rounded-md px-2 text-xs">Annuler</button>
                    </form>
                  ) : (
                    <button type="button" onClick={() => setEditing({ id: quartier.id, name: quartier.name })} title="Corriger le nom" className="rounded-full border border-border bg-card px-2.5 py-1 text-xs hover:border-primary">
                      {quartier.name}
                    </button>
                  )}
                </li>
              ))}
            </ul>
          )}
          <form onSubmit={add} className="space-y-2">
            <Field label="Ajouter des quartiers" htmlFor={`names-${communeId}`} hint="Un nom par ligne. Les quartiers déjà présents sont ignorés.">
              <Textarea id={`names-${communeId}`} value={names} onChange={(e) => setNames(e.target.value)} rows={4} />
            </Field>
            <button className={primaryButton} disabled={action.pending || !names.trim()}>Ajouter</button>
          </form>
        </div>
      )}
    </div>
  )
}
