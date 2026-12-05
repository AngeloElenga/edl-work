import type { Metadata } from 'next'
import { Building2 } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { OrganizationCard } from '@/components/organizations/organization-card'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Input, Select, inputClass } from '@/components/ui/input'
import { SECTORS } from '@/lib/organizations'
import { serverApi, serverData } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import { CitySelect } from '@/components/jobs/job-filters'
import type { City } from '@/lib/types/jobs'
import type { Organization } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Entreprises', description: 'Annuaire des entreprises et organismes de formation présents sur la plateforme.' }

const KEYS = ['q', 'sector', 'city_id', 'commune_id', 'type', 'verified', 'page'] as const

export default async function OrganizationsPage({ searchParams }: { searchParams: Promise<Record<string, string | undefined>> }) {
  const raw = await searchParams
  const params = new URLSearchParams()
  for (const key of KEYS) if (raw[key]) params.set(key, raw[key]!)

  const [results, cities] = await Promise.all([
    serverApi<Paginated<Organization>>(`/organizations?${params}`, { auth: false, revalidate: 60 }),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
  ])

  const pageHref = (page: number) => {
    const next = new URLSearchParams(params)
    next.set('page', String(page))
    return `/entreprises?${next}`
  }

  return (
    <>
      <section className="bg-secondary py-14">
        <div className="container-site">
          <p className="text-xs font-bold tracking-[.15em] text-primary">ENTREPRISES</p>
          <h1 className="mt-3 text-4xl font-bold tracking-tight">Les organisations qui recrutent.</h1>
          <p className="mt-3 text-muted-foreground">Entreprises et organismes de formation ; les organisations vérifiées apparaissent en premier.</p>
          <form className="mt-7 grid grid-cols-1 gap-2 rounded-xl bg-card p-2 shadow-sm md:grid-cols-[1fr_200px_180px_180px_auto]">
            <Input name="q" defaultValue={raw.q} placeholder="Nom de l’organisation" aria-label="Nom de l’organisation" />
            <Select name="sector" defaultValue={raw.sector ?? ''} aria-label="Secteur">
              <option value="">Tous les secteurs</option>
              {Object.entries(SECTORS).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
            </Select>
            <CitySelect name="city_id" cities={cities ?? []} defaultValue={raw.city_id ?? ''} aria-label="Ville" className={inputClass} />
            <Select name="type" defaultValue={raw.type ?? ''} aria-label="Type">
              <option value="">Tous les types</option>
              <option value="company">Entreprises</option>
              <option value="training_organization">Organismes de formation</option>
            </Select>
            <Button type="submit" size="xl">Rechercher</Button>
          </form>
        </div>
      </section>

      <div className="container-site py-12">
        <div className="space-y-4">
        {!results && <Alert tone="error">L’annuaire ne peut pas être chargé pour le moment.</Alert>}
        {results && results.data.length === 0 && <EmptyState icon={Building2} title="Aucune organisation trouvée">Modifiez la recherche ou retirez des filtres.</EmptyState>}
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
          {results?.data.map((organization) => <OrganizationCard key={organization.id} organization={organization} />)}
        </div>
        {results && <Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={pageHref} />}
        </div>
      </div>
    </>
  )
}
