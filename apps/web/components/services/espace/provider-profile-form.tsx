'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { LocationFields, locationFrom, locationPayload } from '@/components/geo/location-fields'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { RATE_UNITS } from '@/lib/services'
import { toast } from '@/lib/toast'
import type { City } from '@/lib/types/jobs'
import type { ProviderProfile, ServiceCategory } from '@/lib/types/services'
import { cn } from '@/lib/utils'
import { CategoryIcon } from '../category-icon'

/** Création et modification du profil de prestataire (domaines, zone, tarif indicatif, visibilité). */
export function ProviderProfileForm({ profile, categories, cities }: { profile: ProviderProfile | null; categories: ServiceCategory[]; cities: City[] }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [form, setForm] = React.useState({
    headline: profile?.headline ?? '',
    bio: profile?.bio ?? '',
    years_experience: profile?.years_experience?.toString() ?? '',
    rate_amount: profile?.rate_amount?.toString() ?? '',
    rate_currency: profile?.rate_currency ?? 'USD',
    rate_unit: profile?.rate_unit ?? 'day',
    availability: profile?.availability ?? 'available',
    travel_radius_km: profile?.travel_radius_km?.toString() ?? '',
    works_remotely: profile?.works_remotely ?? false,
    is_listed: profile?.is_listed ?? true,
  })
  const [selected, setSelected] = React.useState<number[]>(profile?.category_ids ?? [])
  const [location, setLocation] = React.useState(() => locationFrom(profile ?? {}))

  const set = <K extends keyof typeof form>(key: K, value: (typeof form)[K]) => setForm((current) => ({ ...current, [key]: value }))
  const toggle = (id: number) => setSelected((current) => current.includes(id) ? current.filter((item) => item !== id) : current.length < 5 ? [...current, id] : current)
  const err = (name: string) => error?.field(name)

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.put('/me/provider-profile', {
        headline: form.headline,
        bio: form.bio || null,
        years_experience: form.years_experience ? Number(form.years_experience) : null,
        rate_amount: form.rate_amount ? Number(form.rate_amount) : null,
        rate_currency: form.rate_amount ? form.rate_currency : null,
        rate_unit: form.rate_amount ? form.rate_unit : null,
        availability: form.availability,
        travel_radius_km: form.travel_radius_km ? Number(form.travel_radius_km) : null,
        works_remotely: form.works_remotely,
        is_listed: form.is_listed,
        category_ids: selected,
        ...locationPayload(location, { quartiers: false }),
      })
      toast.success(profile ? 'Profil de prestataire enregistré.' : 'Profil de prestataire créé : vous pouvez proposer des devis.')
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Ce que vous proposez</h2>
        <div className="mt-5 grid grid-cols-1 gap-4">
          <Field label="Présentation courte" htmlFor="headline" error={err('headline')} hint="Exemple : Électricien bâtiment et installateur solaire, 8 ans d’expérience">
            <Input {...fieldProps('headline', err('headline'))} value={form.headline} onChange={(e) => set('headline', e.target.value)} maxLength={150} required />
          </Field>
          <Field label="Présentation détaillée" htmlFor="bio" error={err('bio')} hint="Votre parcours, vos méthodes, le matériel dont vous disposez, vos garanties.">
            <Textarea {...fieldProps('bio', err('bio'))} value={form.bio} onChange={(e) => set('bio', e.target.value)} maxLength={3000} rows={6} />
          </Field>
          <fieldset>
            <legend className="text-sm font-semibold">Domaines (5 au plus)</legend>
            {err('category_ids') && <p role="alert" className="mt-1 text-sm text-destructive">{err('category_ids')}</p>}
            <div className="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
              {categories.map((category) => {
                const checked = selected.includes(category.id)
                return (
                  <label key={category.id} className={cn('flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-sm', checked ? 'border-primary bg-secondary' : 'border-border hover:bg-muted')}>
                    <input type="checkbox" checked={checked} onChange={() => toggle(category.id)} className="size-4 accent-primary" />
                    <CategoryIcon name={category.icon} size={17} className="text-primary" />
                    {category.name}
                  </label>
                )
              })}
            </div>
          </fieldset>
          <p className="text-sm text-muted-foreground">Vos compétences se gèrent dans <a href="/espace/parcours/competences" className="font-semibold text-primary">Mon parcours › Compétences</a> : elles comptent dans la correspondance avec les missions.</p>
        </div>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Zone d’intervention et disponibilité</h2>
        <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
          <LocationFields value={location} onChange={setLocation} cities={cities} error={err} quartiers={false} idPrefix="provider-" />
          <Field label="Rayon de déplacement (km)" htmlFor="travel_radius_km" error={err('travel_radius_km')} hint="Distance que vous acceptez de parcourir pour une mission.">
            <Input {...fieldProps('travel_radius_km', err('travel_radius_km'))} type="number" min={1} max={1000} value={form.travel_radius_km} onChange={(e) => set('travel_radius_km', e.target.value)} />
          </Field>
          <Field label="Disponibilité" htmlFor="availability" error={err('availability')}>
            <Select {...fieldProps('availability', err('availability'))} value={form.availability} onChange={(e) => set('availability', e.target.value as typeof form.availability)}>
              <option value="available">Disponible</option>
              <option value="busy">Peu disponible</option>
              <option value="unavailable">Indisponible</option>
            </Select>
          </Field>
          <Field label="Années d’expérience" htmlFor="years_experience" error={err('years_experience')}>
            <Input {...fieldProps('years_experience', err('years_experience'))} type="number" min={0} max={60} value={form.years_experience} onChange={(e) => set('years_experience', e.target.value)} />
          </Field>
          <label className="flex items-center gap-3 text-sm sm:col-span-2">
            <input type="checkbox" checked={form.works_remotely} onChange={(e) => set('works_remotely', e.target.checked)} className="size-4 accent-primary" />
            Je réalise aussi des missions à distance
          </label>
        </div>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Tarif indicatif</h2>
        <p className="mt-1 text-sm text-muted-foreground">Facultatif : chaque mission fait l’objet d’un devis.</p>
        <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
          <Field label="Montant" htmlFor="rate_amount" error={err('rate_amount')}>
            <Input {...fieldProps('rate_amount', err('rate_amount'))} type="number" min={1} value={form.rate_amount} onChange={(e) => set('rate_amount', e.target.value)} />
          </Field>
          <Field label="Devise" htmlFor="rate_currency" error={err('rate_currency')}>
            <Select {...fieldProps('rate_currency', err('rate_currency'))} value={form.rate_currency} onChange={(e) => set('rate_currency', e.target.value as 'USD' | 'CDF')}>
              <option value="USD">USD</option>
              <option value="CDF">CDF</option>
            </Select>
          </Field>
          <Field label="Unité" htmlFor="rate_unit" error={err('rate_unit')}>
            <Select {...fieldProps('rate_unit', err('rate_unit'))} value={form.rate_unit} onChange={(e) => set('rate_unit', e.target.value as typeof form.rate_unit)}>
              {RATE_UNITS.map((unit) => <option key={unit.value} value={unit.value}>{unit.label}</option>)}
            </Select>
          </Field>
        </div>
        <label className="mt-5 flex items-start gap-3 text-sm">
          <input type="checkbox" checked={form.is_listed} onChange={(e) => set('is_listed', e.target.checked)} className="mt-0.5 size-4 accent-primary" />
          <span>Apparaître dans l’annuaire des prestataires <span className="block text-xs text-muted-foreground">Décochez pour répondre aux missions sans être visible dans l’annuaire.</span></span>
        </label>
      </section>

      {error && Object.keys(error.errors).length === 0 && <Alert tone="error">{error.message}</Alert>}
      <button className={primaryButton} disabled={pending}>{pending && <Spinner />}{profile ? 'Enregistrer' : 'Créer mon profil de prestataire'}</button>
    </form>
  )
}
