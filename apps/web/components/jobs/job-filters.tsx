'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { LocateFixed, MapPin, Search, X } from 'lucide-react'
import { CONTRACT_TYPES, EDUCATION_LEVELS, WORKPLACE_TYPES, jobQuery, type JobFilters as Filters } from '@/lib/jobs'
import { cityOptionLabel, citiesByProvince } from '@/lib/geo'
import type { City, Commune, JobCategory } from '@/lib/types/jobs'

type Props = { filters: Filters; categories: JobCategory[]; cities: City[]; communes: Commune[] }

const select = 'h-10 rounded-lg border border-border bg-card px-3 text-sm text-foreground outline-none focus-visible:border-primary'

/** Recherche d'emploi : l'adresse de la page garde les filtres (partageable, bouton Retour). */
export function JobSearchForm({ filters, cities }: Pick<Props, 'filters' | 'cities'>) {
  const router = useRouter()

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    const city = String(data.get('city_id') ?? '')
    router.push(`/emplois?${jobQuery(filters, { q: String(data.get('q') ?? ''), city_id: city, province_id: undefined, ...(city !== (filters.city_id ?? '') ? { commune_id: undefined } : {}), lat: undefined, lng: undefined, radius_km: undefined, sort: undefined, page: undefined })}`)
  }

  return (
    <form onSubmit={submit} key={jobQuery(filters)} className="mt-7 flex max-w-3xl flex-col gap-2 rounded-xl bg-card p-2 shadow-sm sm:flex-row">
      <label className="flex flex-1 items-center gap-2 px-2">
        <Search size={18} className="shrink-0 text-primary" />
        <span className="sr-only">Métier ou compétence</span>
        <input name="q" defaultValue={filters.q} placeholder="Métier ou compétence" className="h-12 w-full bg-transparent px-2 text-sm outline-none" />
      </label>
      <label className="flex items-center gap-2 border-t border-border px-2 sm:w-48 sm:border-l sm:border-t-0">
        <MapPin size={17} className="shrink-0 text-primary" />
        <span className="sr-only">Ville</span>
        <CitySelect name="city_id" cities={cities} defaultValue={filters.city_id ?? ''} className="h-12 w-full bg-transparent text-sm outline-none" />
      </label>
      <button className="rounded-lg bg-primary px-6 py-3 text-sm font-bold text-primary-foreground">Rechercher</button>
    </form>
  )
}

/** Filtres complémentaires et recherche « autour de moi » (GPS). */
export function JobFilters({ filters, categories, communes }: Omit<Props, 'cities'>) {
  const router = useRouter()
  const [locating, setLocating] = React.useState(false)
  const [geoError, setGeoError] = React.useState<string | null>(null)
  const near = Boolean(filters.lat && filters.lng)

  const apply = (overrides: Filters) => router.push(`/emplois?${jobQuery(filters, { ...overrides, page: undefined })}`)

  const aroundMe = () => {
    // Le navigateur n'autorise la localisation que sur une connexion sécurisée (https ou localhost).
    if (!window.isSecureContext) return setGeoError('La localisation n’est possible que sur une connexion sécurisée (https). Choisissez plutôt une ville.')
    if (!navigator.geolocation) return setGeoError('Votre appareil ne permet pas la localisation.')
    setLocating(true)
    setGeoError(null)
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => {
        setLocating(false)
        apply({ lat: coords.latitude.toFixed(5), lng: coords.longitude.toFixed(5), radius_km: filters.radius_km ?? '10', sort: 'distance', city_id: undefined, province_id: undefined, commune_id: undefined })
      },
      (error) => {
        setLocating(false)
        setGeoError(error.code === error.PERMISSION_DENIED
          ? 'Vous avez refusé la localisation. Autorisez-la dans les réglages du navigateur pour ce site, ou choisissez une ville.'
          : 'Position introuvable pour le moment (GPS désactivé ou signal faible). Réessayez ou choisissez une ville.')
      },
      { enableHighAccuracy: true, timeout: 15_000, maximumAge: 300_000 },
    )
  }

  return (
    <div className="space-y-2">
      <div className="flex flex-wrap items-center gap-2">
        {communes.length > 0 && (
          <select aria-label="Commune" className={select} value={filters.commune_id ?? ''} onChange={(e) => apply({ commune_id: e.target.value })}>
            <option value="">Toutes les communes</option>
            {communes.map((commune) => <option key={commune.id} value={commune.id}>{commune.name}</option>)}
          </select>
        )}
        <select aria-label="Catégorie" className={select} value={filters.category_id ?? ''} onChange={(e) => apply({ category_id: e.target.value })}>
          <option value="">Toutes les catégories</option>
          {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
        </select>
        <select aria-label="Type de contrat" className={select} value={filters.contract_type ?? ''} onChange={(e) => apply({ contract_type: e.target.value })}>
          <option value="">Tous les contrats</option>
          {CONTRACT_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
        </select>
        <select aria-label="Lieu de travail" className={select} value={filters.workplace_type ?? ''} onChange={(e) => apply({ workplace_type: e.target.value })}>
          <option value="">Sur site, hybride ou télétravail</option>
          {WORKPLACE_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
        </select>
        <select aria-label="Niveau d’études" className={select} value={filters.education_level ?? ''} onChange={(e) => apply({ education_level: e.target.value })}>
          <option value="">Tous les niveaux d’études</option>
          {EDUCATION_LEVELS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
        </select>
        {near ? (
          <>
            <select aria-label="Rayon de recherche" className={select} value={filters.radius_km ?? '10'} onChange={(e) => apply({ radius_km: e.target.value })}>
              {['2', '5', '10', '20', '50'].map((km) => <option key={km} value={km}>Autour de moi : {km} km</option>)}
            </select>
            <button type="button" onClick={() => apply({ lat: undefined, lng: undefined, radius_km: undefined, sort: undefined })} className="inline-flex h-10 items-center gap-1 rounded-lg px-3 text-sm font-medium text-muted-foreground hover:bg-muted">
              <X size={15} /> Retirer
            </button>
          </>
        ) : (
          <button type="button" onClick={aroundMe} disabled={locating} className="inline-flex h-10 items-center gap-2 rounded-lg border border-border bg-card px-3 text-sm font-semibold text-primary hover:bg-secondary disabled:opacity-60">
            <LocateFixed size={16} /> {locating ? 'Localisation…' : 'Autour de moi'}
          </button>
        )}
      </div>
      {geoError && <p className="text-sm text-destructive">{geoError}</p>}
    </div>
  )
}

/** Choix d'une ville de la RDC, groupée par province (« Toute la RDC » par défaut). */
export function CitySelect({ cities, ...props }: { cities: City[] } & React.ComponentProps<'select'>) {
  return (
    <select {...props}>
      <option value="">Toute la RDC</option>
      {citiesByProvince(cities).map((group) => (
        <optgroup key={group.province} label={group.province}>
          {group.cities.map((city) => <option key={city.id} value={city.id}>{cityOptionLabel(city)}</option>)}
        </optgroup>
      ))}
    </select>
  )
}
