'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { LocateFixed, Sparkles, X } from 'lucide-react'
import { LocationFields, locationFrom, locationPayload } from '@/components/geo/location-fields'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { BUDGET_TYPES, WORKPLACES } from '@/lib/services'
import { toast } from '@/lib/toast'
import type { City } from '@/lib/types/jobs'
import type { BudgetType, Currency, ManagedMission, ServiceCategory, Workplace } from '@/lib/types/services'
import { cn } from '@/lib/utils'

type OrganizationOption = { id: string; name: string }

/** Rédaction d'une mission : besoin, budget, lieu, dates, visibilité. Enregistrée en brouillon, publiée ensuite. */
export function MissionForm({ mission, categories, cities, organizations, aiEnabled }: {
  mission?: ManagedMission
  categories: ServiceCategory[]
  cities: City[]
  organizations: OrganizationOption[]
  aiEnabled: boolean
}) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const ai = useAction()
  const [aiNotes, setAiNotes] = React.useState('')
  const [form, setForm] = React.useState({
    organization_id: mission?.organization?.id ?? '',
    category_id: mission?.category_id?.toString() ?? '',
    title: mission?.title ?? '',
    description: mission?.description ?? '',
    deliverables: mission?.deliverables ?? '',
    budget_type: (mission?.budget.type ?? 'fixed') as BudgetType,
    budget_min: mission?.budget.min?.toString() ?? '',
    budget_max: mission?.budget.max?.toString() ?? '',
    currency: (mission?.budget.currency ?? 'USD') as Currency,
    workplace: (mission?.workplace ?? 'on_site') as Workplace,
    address: mission?.address ?? '',
    starts_on: mission?.starts_on ?? '',
    deadline_on: mission?.deadline_on ?? '',
    duration_days: mission?.duration_days?.toString() ?? '',
    quotes_until: mission?.quotes_until ?? '',
    is_urgent: mission?.is_urgent ?? false,
    visibility: mission?.visibility ?? 'public',
  })
  const [skills, setSkills] = React.useState<string[]>(mission?.skills ?? [])
  const [skillInput, setSkillInput] = React.useState('')
  const [location, setLocation] = React.useState(() => locationFrom(mission ?? {}))
  const [position, setPosition] = React.useState<{ latitude: number; longitude: number } | null>(
    mission?.latitude != null && mission.longitude != null ? { latitude: mission.latitude, longitude: mission.longitude } : null,
  )
  const [geoMessage, setGeoMessage] = React.useState<string | null>(null)

  const set = <K extends keyof typeof form>(key: K, value: (typeof form)[K]) => setForm((current) => ({ ...current, [key]: value }))
  const err = (name: string) => error?.field(name)
  const remote = form.workplace === 'remote'

  const addSkill = () => {
    const name = skillInput.trim()
    if (name.length >= 2 && skills.length < 15 && !skills.some((skill) => skill.toLowerCase() === name.toLowerCase())) setSkills([...skills, name])
    setSkillInput('')
  }

  const locate = () => {
    if (!window.isSecureContext || !navigator.geolocation) return setGeoMessage('La localisation demande une connexion sécurisée (https).')
    setGeoMessage('Localisation en cours…')
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => { setPosition({ latitude: Number(coords.latitude.toFixed(6)), longitude: Number(coords.longitude.toFixed(6)) }); setGeoMessage('Position du lieu enregistrée (communiquée seulement au prestataire retenu).') },
      () => setGeoMessage('Position introuvable ou refusée.'),
      { enableHighAccuracy: true, timeout: 15_000 },
    )
  }

  const draft = () => ai.run(async () => {
    const category = categories.find((item) => String(item.id) === form.category_id)?.name
    const body = await api.post<{ data: { description: string; deliverables: string; skills: string[] } }>('/me/missions/ai-draft', { title: form.title, notes: aiNotes || null, category: category ?? null })
    setForm((current) => ({ ...current, description: body.data.description || current.description, deliverables: body.data.deliverables || current.deliverables }))
    if (body.data.skills.length) setSkills(body.data.skills.slice(0, 15))
    toast.info('Proposition insérée : relisez chaque partie, vous restez l’auteur de la mission.')
  })

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    const quote = form.budget_type === 'quote'
    const body = {
      ...(mission ? {} : { organization_id: form.organization_id || null }),
      category_id: form.category_id ? Number(form.category_id) : null,
      title: form.title,
      description: form.description,
      deliverables: form.deliverables || null,
      skills,
      budget_type: form.budget_type,
      budget_min: form.budget_min === '' ? null : Number(form.budget_min),
      budget_max: form.budget_max === '' ? null : Number(form.budget_max),
      currency: form.currency,
      workplace: form.workplace,
      ...(remote ? { city_id: null, locality: null, commune_id: null, quartier_id: null, quartier_name: null } : locationPayload(location)),
      address: remote ? null : form.address || null,
      latitude: remote ? null : position?.latitude ?? null,
      longitude: remote ? null : position?.longitude ?? null,
      starts_on: form.starts_on || null,
      deadline_on: form.deadline_on || null,
      duration_days: form.duration_days === '' ? null : Number(form.duration_days),
      quotes_until: form.quotes_until || null,
      is_urgent: form.is_urgent,
      visibility: form.visibility,
    }
    if (quote && body.budget_min === null && body.budget_max === null) Object.assign(body, { budget_min: null, budget_max: null })
    run(async () => {
      if (mission) {
        await api.put(`/manage/missions/${mission.id}`, body)
        toast.success('Mission enregistrée.')
        router.push(`/espace/missions/${mission.id}`)
      } else {
        const created = await api.post<{ data: { id: string } }>('/me/missions', body)
        toast.success('Mission enregistrée en brouillon : vérifiez-la puis publiez-la.')
        router.push(`/espace/missions/${created.data.id}`)
      }
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      {!mission && organizations.length > 0 && (
        <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
          <Field label="Pour le compte de" htmlFor="organization_id" error={err('organization_id')} hint="Une mission d’organisation est gérée par son équipe (recruteurs et administrateurs).">
            <Select {...fieldProps('organization_id', err('organization_id'))} value={form.organization_id} onChange={(e) => set('organization_id', e.target.value)}>
              <option value="">Moi-même (particulier)</option>
              {organizations.map((organization) => <option key={organization.id} value={organization.id}>{organization.name}</option>)}
            </Select>
          </Field>
        </section>
      )}

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Le besoin</h2>
        <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Field label="Titre" htmlFor="title" error={err('title')} className="sm:col-span-2" hint="Ex. Installation électrique d’un appartement de 3 pièces">
            <Input {...fieldProps('title', err('title'))} value={form.title} onChange={(e) => set('title', e.target.value)} maxLength={150} required />
          </Field>
          <Field label="Catégorie" htmlFor="category_id" error={err('category_id')} className="sm:col-span-2">
            <Select {...fieldProps('category_id', err('category_id'))} value={form.category_id} onChange={(e) => set('category_id', e.target.value)}>
              <option value="">Choisir…</option>
              {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
            </Select>
          </Field>
        </div>
        {aiEnabled && (
          <div className="mt-5 rounded-xl border border-primary/30 bg-secondary p-4">
            <p className="flex items-center gap-2 text-sm font-bold"><Sparkles size={16} className="text-primary" />Décrire avec l’assistant</p>
            <Textarea value={aiNotes} onChange={(e) => setAiNotes(e.target.value)} rows={2} maxLength={2000} className="mt-2 bg-card" placeholder="Quelques notes : surface, état actuel, matériel déjà acheté, contraintes…" aria-label="Notes pour l’assistant" />
            {ai.error && <Alert tone="error" className="mt-2">{ai.error.field('title') ? 'Indiquez d’abord le titre de la mission.' : ai.error.message}</Alert>}
            <button type="button" onClick={draft} disabled={ai.pending || form.title.trim().length < 5} className="mt-2 inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-primary-foreground disabled:opacity-50">{ai.pending ? <Spinner /> : <Sparkles size={15} />}Proposer une description</button>
          </div>
        )}
        <div className="mt-5 grid grid-cols-1 gap-4">
          <Field label="Description" htmlFor="description" error={err('description')} hint="Contexte, état actuel, résultat attendu, contraintes d’accès. Plus c’est précis, plus les devis le sont.">
            <Textarea {...fieldProps('description', err('description'))} value={form.description} onChange={(e) => set('description', e.target.value)} rows={7} maxLength={10000} required />
          </Field>
          <Field label="À livrer ou à réaliser (facultatif)" htmlFor="deliverables" error={err('deliverables')}>
            <Textarea {...fieldProps('deliverables', err('deliverables'))} value={form.deliverables} onChange={(e) => set('deliverables', e.target.value)} rows={4} maxLength={5000} />
          </Field>
          <div>
            <label htmlFor="skill-input" className="text-sm font-semibold">Compétences recherchées</label>
            <div className="mt-1.5 flex gap-2">
              <Input id="skill-input" value={skillInput} onChange={(e) => setSkillInput(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addSkill() } }} placeholder="Ex. Électricité bâtiment" maxLength={100} />
              <button type="button" onClick={addSkill} className="rounded-lg border border-border px-4 text-sm font-semibold hover:bg-muted">Ajouter</button>
            </div>
            {skills.length > 0 && (
              <div className="mt-2 flex flex-wrap gap-2">
                {skills.map((skill) => <span key={skill} className="inline-flex items-center gap-1 rounded-full bg-secondary px-3 py-1 text-sm">{skill}<button type="button" onClick={() => setSkills(skills.filter((item) => item !== skill))} aria-label={`Retirer ${skill}`}><X size={13} /></button></span>)}
              </div>
            )}
          </div>
        </div>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Budget</h2>
        <div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
          {BUDGET_TYPES.map((type) => (
            <label key={type.value} className={cn('cursor-pointer rounded-lg border p-3 text-sm', form.budget_type === type.value ? 'border-primary bg-secondary' : 'border-border hover:bg-muted')}>
              <input type="radio" name="budget_type" value={type.value} checked={form.budget_type === type.value} onChange={() => set('budget_type', type.value)} className="sr-only" />
              <span className="font-semibold">{type.label}</span>
              <span className="mt-0.5 block text-xs text-muted-foreground">{type.hint}</span>
            </label>
          ))}
        </div>
        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
          <Field label={form.budget_type === 'quote' ? 'Budget minimal (facultatif)' : 'Budget minimal'} htmlFor="budget_min" error={err('budget_min')}>
            <Input {...fieldProps('budget_min', err('budget_min'))} type="number" min={1} value={form.budget_min} onChange={(e) => set('budget_min', e.target.value)} />
          </Field>
          <Field label={form.budget_type === 'quote' ? 'Budget maximal (facultatif)' : 'Budget maximal'} htmlFor="budget_max" error={err('budget_max')}>
            <Input {...fieldProps('budget_max', err('budget_max'))} type="number" min={1} value={form.budget_max} onChange={(e) => set('budget_max', e.target.value)} />
          </Field>
          <Field label="Devise" htmlFor="currency" error={err('currency')}>
            <Select {...fieldProps('currency', err('currency'))} value={form.currency} onChange={(e) => set('currency', e.target.value as Currency)}>
              <option value="USD">USD</option>
              <option value="CDF">CDF</option>
            </Select>
          </Field>
        </div>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Lieu</h2>
        <div className="mt-4 flex flex-wrap gap-2">
          {WORKPLACES.map((item) => (
            <label key={item.value} className={cn('cursor-pointer rounded-lg border px-4 py-2.5 text-sm font-semibold', form.workplace === item.value ? 'border-primary bg-secondary text-primary' : 'border-border hover:bg-muted')}>
              <input type="radio" name="workplace" value={item.value} checked={form.workplace === item.value} onChange={() => set('workplace', item.value)} className="sr-only" />{item.label}
            </label>
          ))}
        </div>
        {!remote && (
          <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <LocationFields value={location} onChange={setLocation} cities={cities} error={err} required />
            <Field label="Adresse précise (privée)" htmlFor="address" error={err('address')} className="sm:col-span-2" hint="Communiquée seulement au prestataire retenu, après la signature du contrat. Les autres voient la commune et la ville.">
              <Input {...fieldProps('address', err('address'))} value={form.address} onChange={(e) => set('address', e.target.value)} maxLength={255} />
            </Field>
            <div className="sm:col-span-2">
              <div className="flex flex-wrap items-center gap-2">
                <button type="button" onClick={locate} className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-3 py-2 text-sm font-semibold text-primary hover:bg-secondary"><LocateFixed size={16} />{position ? 'Mettre à jour la position du lieu' : 'Je suis sur le lieu : utiliser ma position'}</button>
                {position && <button type="button" onClick={() => setPosition(null)} className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-sm text-muted-foreground hover:bg-muted"><X size={14} />Effacer</button>}
              </div>
              {geoMessage && <p className="mt-2 text-sm text-muted-foreground">{geoMessage}</p>}
            </div>
          </div>
        )}
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Dates et diffusion</h2>
        <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Field label="Début souhaité" htmlFor="starts_on" error={err('starts_on')}><Input {...fieldProps('starts_on', err('starts_on'))} type="date" value={form.starts_on} onChange={(e) => set('starts_on', e.target.value)} /></Field>
          <Field label="Fin souhaitée" htmlFor="deadline_on" error={err('deadline_on')}><Input {...fieldProps('deadline_on', err('deadline_on'))} type="date" value={form.deadline_on} onChange={(e) => set('deadline_on', e.target.value)} /></Field>
          <Field label="Durée estimée (jours)" htmlFor="duration_days" error={err('duration_days')}><Input {...fieldProps('duration_days', err('duration_days'))} type="number" min={1} value={form.duration_days} onChange={(e) => set('duration_days', e.target.value)} /></Field>
          <Field label="Devis acceptés jusqu’au" htmlFor="quotes_until" error={err('quotes_until')}><Input {...fieldProps('quotes_until', err('quotes_until'))} type="date" value={form.quotes_until} onChange={(e) => set('quotes_until', e.target.value)} /></Field>
          <Field label="Diffusion" htmlFor="visibility" error={err('visibility')} className="sm:col-span-2">
            <Select {...fieldProps('visibility', err('visibility'))} value={form.visibility} onChange={(e) => set('visibility', e.target.value as 'public' | 'invited')}>
              <option value="public">Publique : visible de tous les prestataires</option>
              <option value="invited">Sur invitation : seuls les prestataires que j’invite la voient</option>
            </Select>
          </Field>
          <label className="flex items-center gap-3 text-sm sm:col-span-2">
            <input type="checkbox" checked={form.is_urgent} onChange={(e) => set('is_urgent', e.target.checked)} className="size-4 accent-primary" />
            Mission urgente (mise en avant dans les résultats)
          </label>
        </div>
      </section>

      {error && <Alert tone="error">{Object.keys(error.errors).length ? 'Certains champs sont à corriger.' : error.message}</Alert>}
      <button className={primaryButton} disabled={pending}>{pending && <Spinner />}{mission ? 'Enregistrer' : 'Enregistrer le brouillon'}</button>
    </form>
  )
}
