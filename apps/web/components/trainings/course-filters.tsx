'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { MapPin, Search } from 'lucide-react'
import { CitySelect } from '@/components/jobs/job-filters'
import { COURSE_FORMATS, COURSE_LEVELS } from '@/lib/trainings'
import type { City } from '@/lib/types/jobs'

export type CourseFilters = Partial<Record<'q' | 'category_id' | 'format' | 'level' | 'price' | 'city_id' | 'certificate' | 'sort' | 'page', string>>

export const COURSE_FILTER_KEYS = ['q', 'category_id', 'format', 'level', 'price', 'city_id', 'certificate', 'sort', 'page'] as const

export function courseQuery(filters: CourseFilters, overrides: CourseFilters = {}): string {
  const params = new URLSearchParams()
  for (const [key, value] of Object.entries({ ...filters, ...overrides })) if (value) params.set(key, value)
  return params.toString()
}

const select = 'h-10 rounded-lg border border-border bg-card px-3 text-sm text-foreground outline-none focus-visible:border-primary'

/** Recherche du catalogue : les filtres vivent dans l'adresse (partageable, bouton Retour). */
export function CourseSearchForm({ filters, cities }: { filters: CourseFilters; cities: City[] }) {
  const router = useRouter()

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    router.push(`/formations?${courseQuery(filters, { q: String(data.get('q') ?? ''), city_id: String(data.get('city_id') ?? ''), page: undefined })}`)
  }

  return (
    <form onSubmit={submit} key={courseQuery(filters)} className="mt-7 flex max-w-3xl flex-col gap-2 rounded-xl bg-card p-2 shadow-sm sm:flex-row">
      <label className="flex flex-1 items-center gap-2 px-2">
        <Search size={18} className="shrink-0 text-primary" />
        <span className="sr-only">Formation ou compétence</span>
        <input name="q" defaultValue={filters.q} placeholder="Formation ou compétence" className="h-12 w-full bg-transparent px-2 text-sm outline-none" />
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

export function CourseFilterBar({ filters, categories }: { filters: CourseFilters; categories: { id: number; name: string }[] }) {
  const router = useRouter()
  const apply = (overrides: CourseFilters) => router.push(`/formations?${courseQuery(filters, { ...overrides, page: undefined })}`)

  return (
    <div className="flex flex-wrap items-center gap-2">
      <select aria-label="Catégorie" className={select} value={filters.category_id ?? ''} onChange={(e) => apply({ category_id: e.target.value })}>
        <option value="">Toutes les catégories</option>
        {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
      </select>
      <select aria-label="Modalité" className={select} value={filters.format ?? ''} onChange={(e) => apply({ format: e.target.value })}>
        <option value="">En ligne, présentiel ou mixte</option>
        {COURSE_FORMATS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
      </select>
      <select aria-label="Niveau" className={select} value={filters.level ?? ''} onChange={(e) => apply({ level: e.target.value })}>
        <option value="">Tous les niveaux</option>
        {COURSE_LEVELS.filter((item) => item.value !== 'all').map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
      </select>
      <select aria-label="Prix" className={select} value={filters.price ?? ''} onChange={(e) => apply({ price: e.target.value })}>
        <option value="">Gratuites et payantes</option>
        <option value="free">Gratuites</option>
        <option value="paid">Payantes</option>
      </select>
      <label className="inline-flex h-10 items-center gap-2 rounded-lg border border-border bg-card px-3 text-sm">
        <input type="checkbox" checked={filters.certificate === '1'} onChange={(e) => apply({ certificate: e.target.checked ? '1' : undefined })} className="size-4 accent-primary" />
        Avec attestation
      </label>
      <select aria-label="Trier" className={select} value={filters.sort ?? ''} onChange={(e) => apply({ sort: e.target.value })}>
        <option value="">Les plus récentes</option>
        <option value="upcoming">Prochaines séances</option>
        <option value="rating">Les mieux notées</option>
      </select>
    </div>
  )
}
