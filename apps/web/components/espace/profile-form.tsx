'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { LocateFixed, X } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { AVAILABILITY, LANGUAGE_SUGGESTIONS, VISIBILITY_FIELDS, VISIBILITY_OPTIONS } from '@/lib/profile'
import type { Commune } from '@/lib/types/jobs'
import type { Profile, Quartier, Visibility, VisibilityKey } from '@/lib/types/profile'
import { primaryButton } from './ui'

export function ProfileForm({ profile, communes }: { profile: Profile; communes: Commune[] }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [saved, setSaved] = React.useState(false)
  const [form, setForm] = React.useState({
    first_name: profile.first_name,
    last_name: profile.last_name,
    headline: profile.headline ?? '',
    bio: profile.bio ?? '',
    birth_date: profile.birth_date ?? '',
    commune_id: profile.location.commune_id ? String(profile.location.commune_id) : '',
    quartier_id: profile.location.quartier_id ? String(profile.location.quartier_id) : '',
    availability: profile.availability ?? '',
    website: profile.website ?? '',
    linkedin_url: profile.linkedin_url ?? '',
  })
  const [languages, setLanguages] = React.useState<string[]>(profile.languages)
  const [languageInput, setLanguageInput] = React.useState('')
  const [position, setPosition] = React.useState<{ latitude: number; longitude: number } | null>(
    profile.location.latitude !== null && profile.location.longitude !== null ? { latitude: profile.location.latitude, longitude: profile.location.longitude } : null,
  )
  const [geoMessage, setGeoMessage] = React.useState<string | null>(null)
  const [visibility, setVisibility] = React.useState(profile.visibility)
  const [quartiers, setQuartiers] = React.useState<Quartier[]>([])
  // Quartier saisi librement quand la liste officielle de la commune n'est pas encore enregistrée.
  const [quartierName, setQuartierName] = React.useState(profile.location.quartier_id ? '' : (profile.location.quartier ?? ''))

  const commune = communes.find((item) => String(item.id) === form.commune_id)

  React.useEffect(() => {
    if (!commune) { setQuartiers([]); return }
    api.get<{ data: Quartier[] }>(`/geo/communes/${commune.slug}/quartiers`).then((body) => setQuartiers(body.data)).catch(() => setQuartiers([]))
  }, [commune])

  const update = (name: keyof typeof form) => (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) => {
    setSaved(false)
    setForm((current) => ({ ...current, [name]: event.target.value, ...(name === 'commune_id' ? { quartier_id: '' } : {}) }))
  }

  const addLanguage = (value: string) => {
    const name = value.trim()
    if (name && !languages.some((item) => item.toLowerCase() === name.toLowerCase()) && languages.length < 10) setLanguages([...languages, name])
    setLanguageInput('')
  }

  const locate = () => {
    if (!window.isSecureContext) return setGeoMessage('La localisation n’est possible que sur une connexion sécurisée (https).')
    if (!navigator.geolocation) return setGeoMessage('Votre appareil ne permet pas la localisation.')
    setGeoMessage('Localisation en cours…')
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => { setPosition({ latitude: Number(coords.latitude.toFixed(6)), longitude: Number(coords.longitude.toFixed(6)) }); setGeoMessage(null) },
      (geoError) => setGeoMessage(geoError.code === geoError.PERMISSION_DENIED ? 'Localisation refusée. Autorisez-la dans les réglages du navigateur pour ce site.' : 'Position introuvable pour le moment. Réessayez.'),
      { enableHighAccuracy: true, timeout: 15_000 },
    )
  }

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.put('/me/profile', {
        ...form,
        headline: form.headline || null,
        bio: form.bio || null,
        birth_date: form.birth_date || null,
        commune_id: form.commune_id ? Number(form.commune_id) : null,
        quartier_id: form.quartier_id ? Number(form.quartier_id) : null,
        quartier_name: form.quartier_id || !form.commune_id ? null : quartierName.trim() || null,
        availability: form.availability || null,
        website: form.website || null,
        linkedin_url: form.linkedin_url || null,
        languages,
        latitude: position?.latitude ?? null,
        longitude: position?.longitude ?? null,
        visibility,
      })
      setSaved(true)
      router.refresh()
    })
  }

  const err = (name: string) => error?.field(name)

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      {error && Object.keys(error.errors).length === 0 && <Alert tone="error">{error.message}</Alert>}
      {error && Object.keys(error.errors).length > 0 && <Alert tone="error">Certains champs sont à corriger.</Alert>}
      {saved && <Alert tone="success">Profil enregistré.</Alert>}

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Informations personnelles et professionnelles</h2>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <Field label="Prénom" htmlFor="first_name" error={err('first_name')}><Input {...fieldProps('first_name', err('first_name'))} value={form.first_name} onChange={update('first_name')} autoComplete="given-name" /></Field>
          <Field label="Nom" htmlFor="last_name" error={err('last_name')}><Input {...fieldProps('last_name', err('last_name'))} value={form.last_name} onChange={update('last_name')} autoComplete="family-name" /></Field>
          <Field label="Titre professionnel" htmlFor="headline" error={err('headline')} className="sm:col-span-2" hint="Exemple : Comptable, 5 ans d’expérience en PME">
            <Input {...fieldProps('headline', err('headline'))} value={form.headline} onChange={update('headline')} maxLength={150} />
          </Field>
          <Field label="Présentation" htmlFor="bio" error={err('bio')} className="sm:col-span-2">
            <Textarea {...fieldProps('bio', err('bio'))} value={form.bio} onChange={update('bio')} maxLength={2000} rows={5} />
          </Field>
          <Field label="Disponibilité" htmlFor="availability" error={err('availability')}>
            <Select {...fieldProps('availability', err('availability'))} value={form.availability} onChange={update('availability')}>
              <option value="">Non précisée</option>
              {AVAILABILITY.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
            </Select>
          </Field>
          <Field label="Date de naissance" htmlFor="birth_date" error={err('birth_date')} hint="Jamais affichée publiquement.">
            <Input {...fieldProps('birth_date', err('birth_date'))} type="date" value={form.birth_date} onChange={update('birth_date')} />
          </Field>
        </div>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Localisation</h2>
        <p className="mt-1 text-sm text-muted-foreground">Elle sert à vous proposer des offres proches de chez vous.</p>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <Field label="Commune" htmlFor="commune_id" error={err('commune_id')}>
            <Select {...fieldProps('commune_id', err('commune_id'))} value={form.commune_id} onChange={update('commune_id')}>
              <option value="">Choisir une commune</option>
              {communes.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
            </Select>
          </Field>
          {quartiers.length > 0 ? (
            <Field label="Quartier" htmlFor="quartier_id" error={err('quartier_id')}>
              <Select {...fieldProps('quartier_id', err('quartier_id'))} value={form.quartier_id} onChange={update('quartier_id')}>
                <option value="">Choisir un quartier</option>
                {quartiers.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
              </Select>
            </Field>
          ) : (
            <Field label="Quartier" htmlFor="quartier_name" error={err('quartier_name')} hint={commune ? undefined : 'Choisissez d’abord la commune.'}>
              <Input {...fieldProps('quartier_name', err('quartier_name'))} value={quartierName} onChange={(e) => { setSaved(false); setQuartierName(e.target.value) }} disabled={!commune} maxLength={150} placeholder="Ex. Matonge" />
            </Field>
          )}
          <div className="sm:col-span-2">
            <p className="text-sm font-semibold">Position précise (facultative)</p>
            <div className="mt-2 flex flex-wrap items-center gap-2">
              <button type="button" onClick={locate} className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-3 py-2 text-sm font-semibold text-primary hover:bg-secondary"><LocateFixed size={16} />{position ? 'Mettre à jour ma position' : 'Utiliser ma position'}</button>
              {position && (
                <>
                  <span className="text-sm text-muted-foreground">Position enregistrée ({position.latitude.toFixed(4)}, {position.longitude.toFixed(4)})</span>
                  <button type="button" onClick={() => setPosition(null)} className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-sm text-muted-foreground hover:bg-muted"><X size={14} />Effacer</button>
                </>
              )}
            </div>
            {geoMessage && <p className="mt-2 text-sm text-muted-foreground">{geoMessage}</p>}
            {err('latitude') && <p role="alert" className="mt-2 text-sm text-destructive">{err('latitude')}</p>}
          </div>
        </div>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Langues et liens</h2>
        <div className="mt-5 space-y-4">
          <div>
            <label htmlFor="language" className="text-sm font-semibold">Langues parlées</label>
            <div className="mt-2 flex flex-wrap gap-2">
              {languages.map((language) => (
                <span key={language} className="inline-flex items-center gap-1 rounded-lg bg-secondary px-3 py-1.5 text-sm font-medium text-primary">
                  {language}
                  <button type="button" onClick={() => setLanguages(languages.filter((item) => item !== language))} aria-label={`Retirer ${language}`}><X size={14} /></button>
                </span>
              ))}
            </div>
            <div className="mt-2 flex gap-2">
              <Input id="language" list="languages" value={languageInput} onChange={(e) => setLanguageInput(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addLanguage(languageInput) } }} placeholder="Ajouter une langue" className="max-w-xs" />
              <datalist id="languages">{LANGUAGE_SUGGESTIONS.map((item) => <option key={item} value={item} />)}</datalist>
              <button type="button" onClick={() => addLanguage(languageInput)} className="rounded-lg border border-border px-4 text-sm font-semibold hover:bg-muted">Ajouter</button>
            </div>
            {err('languages') && <p role="alert" className="mt-1 text-sm text-destructive">{err('languages')}</p>}
          </div>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Site ou portfolio" htmlFor="website" error={err('website')}><Input {...fieldProps('website', err('website'))} type="url" value={form.website} onChange={update('website')} placeholder="https://" /></Field>
            <Field label="Profil LinkedIn" htmlFor="linkedin_url" error={err('linkedin_url')}><Input {...fieldProps('linkedin_url', err('linkedin_url'))} type="url" value={form.linkedin_url} onChange={update('linkedin_url')} placeholder="https://www.linkedin.com/in/…" /></Field>
          </div>
        </div>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Qui peut voir quoi</h2>
        <p className="mt-1 text-sm text-muted-foreground">Les recruteurs des offres auxquelles vous postulez voient toujours votre candidature complète.</p>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          {VISIBILITY_FIELDS.map(({ key, label }) => (
            <Field key={key} label={label} htmlFor={`visibility-${key}`}>
              <Select id={`visibility-${key}`} value={visibility[key as VisibilityKey]} onChange={(e) => setVisibility({ ...visibility, [key]: e.target.value as Visibility })}>
                {VISIBILITY_OPTIONS.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
              </Select>
            </Field>
          ))}
        </div>
      </section>

      <button type="submit" disabled={pending} className={primaryButton}>{pending && <Spinner />} Enregistrer le profil</button>
    </form>
  )
}
