'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { MapPin, Search } from 'lucide-react'
import { CitySelect } from '@/components/jobs/job-filters'
import { BUDGET_TYPES, WORKPLACES, queryString, type MissionFilters, type ProviderFilters } from '@/lib/services'
import type { City } from '@/lib/types/jobs'
import type { ServiceCategory } from '@/lib/types/services'

const select = 'h-10 rounded-lg border border-border bg-card px-3 text-sm text-foreground outline-none focus-visible:border-primary'

/** Recherche (mot-clé et ville) : les filtres vivent dans l'adresse, partageable. */
export function ServiceSearchForm({ base, filters, cities, placeholder }: { base: string; filters: Record<string, string | undefined>; cities: City[]; placeholder: string }) {
  const router = useRouter()

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    router.push(`${base}?${queryString(filters, { q: String(data.get('q') ?? ''), city_id: String(data.get('city_id') ?? ''), page: undefined })}`)
  }

  return (
    <form onSubmit={submit} key={queryString(filters)} className="mt-7 flex max-w-3xl flex-col gap-2 rounded-xl bg-card p-2 shadow-sm sm:flex-row">
      <label className="flex flex-1 items-center gap-2 px-2">
        <Search size={18} className="shrink-0 text-primary" />
        <span className="sr-only">{placeholder}</span>
        <input name="q" defaultValue={filters.q} placeholder={placeholder} className="h-12 w-full bg-transparent px-2 text-sm outline-none" />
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

export function MissionFilterBar({ filters, categories }: { filters: MissionFilters; categories: ServiceCategory[] }) {
  const router = useRouter()
  const apply = (overrides: MissionFilters) => router.push(`/services/missions?${queryString(filters, { ...overrides, page: undefined })}`)

  return (
    <div className="flex flex-wrap items-center gap-2">
      <select aria-label="Catégorie" className={select} value={filters.category_id ?? ''} onChange={(e) => apply({ category_id: e.target.value })}>
        <option value="">Toutes les catégories</option>
        {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
      </select>
      <select aria-label="Lieu de réalisation" className={select} value={filters.workplace ?? ''} onChange={(e) => apply({ workplace: e.target.value })}>
        <option value="">Sur place ou à distance</option>
        {WORKPLACES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
      </select>
      <select aria-label="Budget" className={select} value={filters.budget_type ?? ''} onChange={(e) => apply({ budget_type: e.target.value })}>
        <option value="">Tous les budgets</option>
        {BUDGET_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
      </select>
      <label className="inline-flex h-10 items-center gap-2 rounded-lg border border-border bg-card px-3 text-sm">
        <input type="checkbox" checked={filters.urgent === '1'} onChange={(e) => apply({ urgent: e.target.checked ? '1' : undefined })} className="size-4 accent-primary" />
        Urgentes
      </label>
      <select aria-label="Trier" className={select} value={filters.sort ?? ''} onChange={(e) => apply({ sort: e.target.value })}>
        <option value="">Les plus récentes</option>
        <option value="deadline">Date limite des devis</option>
        <option value="budget">Budget le plus élevé</option>
      </select>
    </div>
  )
}

export function ProviderFilterBar({ filters, categories }: { filters: ProviderFilters; categories: ServiceCategory[] }) {
  const router = useRouter()
  const apply = (overrides: ProviderFilters) => router.push(`/services/prestataires?${queryString(filters, { ...overrides, page: undefined })}`)

  return (
    <div className="flex flex-wrap items-center gap-2">
      <select aria-label="Domaine" className={select} value={filters.category_id ?? ''} onChange={(e) => apply({ category_id: e.target.value })}>
        <option value="">Tous les domaines</option>
        {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
      </select>
      <select aria-label="Disponibilité" className={select} value={filters.availability ?? ''} onChange={(e) => apply({ availability: e.target.value })}>
        <option value="">Toutes disponibilités</option>
        <option value="available">Disponibles</option>
        <option value="busy">Peu disponibles</option>
      </select>
      <select aria-label="Note minimale" className={select} value={filters.min_rating ?? ''} onChange={(e) => apply({ min_rating: e.target.value })}>
        <option value="">Toutes les notes</option>
        <option value="4">4 étoiles et plus</option>
        <option value="3">3 étoiles et plus</option>
      </select>
      <label className="inline-flex h-10 items-center gap-2 rounded-lg border border-border bg-card px-3 text-sm">
        <input type="checkbox" checked={filters.remote === '1'} onChange={(e) => apply({ remote: e.target.checked ? '1' : undefined })} className="size-4 accent-primary" />
        À distance
      </label>
      <select aria-label="Trier" className={select} value={filters.sort ?? ''} onChange={(e) => apply({ sort: e.target.value })}>
        <option value="">Les mieux notés</option>
        <option value="experience">Les plus expérimentés</option>
        <option value="recent">Les plus récents</option>
      </select>
    </div>
  )
}
