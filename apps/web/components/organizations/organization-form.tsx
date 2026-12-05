'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { LEGAL_FORMS, ORGANIZATION_SIZES, ORGANIZATION_TYPES, REGISTRATION_TYPES, SECTORS } from '@/lib/organizations'
import { LocationFields, locationFrom, locationPayload } from '@/components/geo/location-fields'
import type { City } from '@/lib/types/jobs'
import type { OrganizationDetail } from '@/lib/types/user'

const card = 'rounded-xl border border-border bg-card p-5 sm:p-6'

/** Création (sans `organization`) ou modification d'une organisation. */
export function OrganizationForm({ organization, cities, defaultType, seeksJobs = false }: { organization?: OrganizationDetail; cities: City[]; defaultType?: string; seeksJobs?: boolean }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [saved, setSaved] = React.useState(false)
  const [form, setForm] = React.useState({
    name: organization?.name ?? '',
    type: organization?.type ?? (ORGANIZATION_TYPES.some((item) => item.value === defaultType) ? defaultType! : 'company'),
    registration_type: organization?.registration_type ?? 'informal',
    sector: organization?.sector ?? '',
    description: organization?.description ?? '',
    size: organization?.size ?? '',
    founded_year: organization?.founded_year ? String(organization.founded_year) : '',
    email: organization?.email ?? '',
    phone: organization?.phone ?? '',
    website: organization?.website ?? '',
    address: organization?.location.address ?? '',
    legal_name: organization?.legal_name ?? '',
    legal_form: organization?.legal_form ?? '',
    rccm: organization?.rccm ?? '',
    id_nat: organization?.id_nat ?? '',
    nif: organization?.nif ?? '',
  })

  const [location, setLocation] = React.useState(() => locationFrom({
    city_id: organization?.city_id,
    locality: organization?.locality,
    commune_id: organization?.commune_id,
    quartier_id: organization?.quartier_id,
    quartier_name: organization?.quartier_id ? null : organization?.location.quartier,
  }))

  const set = (name: keyof typeof form) => (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) => {
    setSaved(false)
    setForm((current) => ({ ...current, [name]: event.target.value }))
  }

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    const registered = form.registration_type === 'registered'
    const body: Record<string, unknown> = {
      name: form.name,
      registration_type: form.registration_type,
      sector: form.sector || null,
      description: form.description || null,
      size: form.size || null,
      founded_year: form.founded_year ? Number(form.founded_year) : null,
      email: form.email || null,
      phone: form.phone || null,
      website: form.website || null,
      ...locationPayload(location),
      address: form.address || null,
      legal_name: registered ? form.legal_name || null : null,
      legal_form: registered ? form.legal_form || null : null,
      rccm: registered ? form.rccm || null : null,
      id_nat: registered ? form.id_nat || null : null,
      nif: registered ? form.nif || null : null,
    }
    run(async () => {
      if (organization) {
        await api.put(`/organizations/${organization.id}`, body)
        setSaved(true)
        router.refresh()
      } else {
        const created = await api.post<{ data: { id: string } }>('/organizations', { ...body, type: form.type })
        router.push(`/espace/organisations/${created.data.id}`)
        router.refresh()
      }
    })
  }

  const err = (name: string) => error?.field(name)
  const registered = form.registration_type === 'registered'

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      {error && <Alert tone="error">{Object.keys(error.errors).length ? 'Certains champs sont à corriger.' : error.message}</Alert>}
      {saved && <Alert tone="success">Organisation enregistrée.</Alert>}
      {!organization && seeksJobs && (
        <Alert tone="warning">
          En devenant propriétaire d’une organisation, ce compte agit pour elle : la recherche d’emploi (candidatures, emplois enregistrés, suggestions) y sera désactivée et le profil « Candidat » retiré. Vos candidatures déjà envoyées restent consultables par les recruteurs concernés.
        </Alert>
      )}

      <section className={card}>
        <h2 className="text-lg font-bold">Identité</h2>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <Field label="Nom de l’organisation" htmlFor="name" error={err('name')} className="sm:col-span-2"><Input {...fieldProps('name', err('name'))} value={form.name} onChange={set('name')} maxLength={150} required /></Field>
          {!organization && (
            <Field label="Type" htmlFor="type" error={err('type')}>
              <Select {...fieldProps('type', err('type'))} value={form.type} onChange={set('type')}>{ORGANIZATION_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</Select>
            </Field>
          )}
          <Field label="Statut juridique" htmlFor="registration_type" error={err('registration_type')} hint="Une activité non immatriculée peut aussi recruter et être vérifiée.">
            <Select {...fieldProps('registration_type', err('registration_type'))} value={form.registration_type} onChange={set('registration_type')}>{REGISTRATION_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</Select>
          </Field>
          <Field label="Secteur d’activité" htmlFor="sector" error={err('sector')}>
            <Select {...fieldProps('sector', err('sector'))} value={form.sector} onChange={set('sector')}>
              <option value="">Choisir un secteur</option>
              {Object.entries(SECTORS).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
            </Select>
          </Field>
          <Field label="Taille" htmlFor="size" error={err('size')}>
            <Select {...fieldProps('size', err('size'))} value={form.size} onChange={set('size')}>
              <option value="">Non précisée</option>
              {ORGANIZATION_SIZES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
            </Select>
          </Field>
          <Field label="Année de création" htmlFor="founded_year" error={err('founded_year')}><Input {...fieldProps('founded_year', err('founded_year'))} type="number" inputMode="numeric" value={form.founded_year} onChange={set('founded_year')} min={1900} max={new Date().getFullYear()} /></Field>
          <Field label="Présentation" htmlFor="description" error={err('description')} className="sm:col-span-2"><Textarea {...fieldProps('description', err('description'))} value={form.description} onChange={set('description')} rows={5} maxLength={5000} /></Field>
        </div>
      </section>

      {registered && (
        <section className={card}>
          <h2 className="text-lg font-bold">Identifiants légaux</h2>
          <p className="mt-1 text-sm text-muted-foreground">Nécessaires pour le badge « Entreprise immatriculée vérifiée ». Ils ne sont jamais publiés.</p>
          <div className="mt-5 grid gap-4 sm:grid-cols-2">
            <Field label="Raison sociale" htmlFor="legal_name" error={err('legal_name')}><Input {...fieldProps('legal_name', err('legal_name'))} value={form.legal_name} onChange={set('legal_name')} maxLength={200} /></Field>
            <Field label="Forme juridique" htmlFor="legal_form" error={err('legal_form')}>
              <Select {...fieldProps('legal_form', err('legal_form'))} value={form.legal_form} onChange={set('legal_form')}>
                <option value="">Choisir</option>
                {LEGAL_FORMS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
              </Select>
            </Field>
            <Field label="RCCM" htmlFor="rccm" error={err('rccm')}><Input {...fieldProps('rccm', err('rccm'))} value={form.rccm} onChange={set('rccm')} placeholder="CD/KNG/RCCM/…" maxLength={50} /></Field>
            <Field label="ID NAT" htmlFor="id_nat" error={err('id_nat')}><Input {...fieldProps('id_nat', err('id_nat'))} value={form.id_nat} onChange={set('id_nat')} maxLength={50} /></Field>
            <Field label="NIF" htmlFor="nif" error={err('nif')}><Input {...fieldProps('nif', err('nif'))} value={form.nif} onChange={set('nif')} maxLength={50} /></Field>
          </div>
        </section>
      )}

      <section className={card}>
        <h2 className="text-lg font-bold">Coordonnées et adresse</h2>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <Field label="Téléphone" htmlFor="phone" error={err('phone')}><Input {...fieldProps('phone', err('phone'))} type="tel" value={form.phone} onChange={set('phone')} /></Field>
          <Field label="E-mail" htmlFor="email" error={err('email')}><Input {...fieldProps('email', err('email'))} type="email" value={form.email} onChange={set('email')} /></Field>
          <Field label="Site web" htmlFor="website" error={err('website')} className="sm:col-span-2"><Input {...fieldProps('website', err('website'))} type="url" value={form.website} onChange={set('website')} placeholder="https://" /></Field>
          <LocationFields value={location} onChange={(value) => { setSaved(false); setLocation(value) }} cities={cities} error={err} />
          <Field label="Adresse" htmlFor="address" error={err('address')} className="sm:col-span-2"><Input {...fieldProps('address', err('address'))} value={form.address} onChange={set('address')} placeholder="N°, avenue, repère" maxLength={255} /></Field>
        </div>
      </section>

      <button type="submit" disabled={pending || form.name.trim().length < 2} className={primaryButton}>{pending && <Spinner />} {organization ? 'Enregistrer' : 'Créer l’organisation'}</button>
    </form>
  )
}
