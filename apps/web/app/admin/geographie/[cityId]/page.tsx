import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { AddCommuneForm, QuartiersEditor } from '@/components/admin/geo-forms'
import { PageHeader } from '@/components/espace/page-header'
import { BackLink } from '@/components/espace/ui'
import { serverData } from '@/lib/server/api'
import type { City, Commune } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Communes et quartiers' }

export default async function CityAdminPage({ params }: { params: Promise<{ cityId: string }> }) {
  const { cityId } = await params
  if (!/^\d+$/.test(cityId)) notFound()

  const [cities, communes] = await Promise.all([
    serverData<City[]>('/geo/cities', { auth: false }),
    serverData<(Commune & { quartiers_count?: number })[]>(`/geo/communes?city_id=${cityId}`, { auth: false }),
  ])
  const city = cities?.find((item) => String(item.id) === cityId)
  if (!city) notFound()

  const byDistrict = new Map<string, typeof communes>()
  for (const commune of communes ?? []) {
    const key = commune.district ?? ''
    byDistrict.set(key, [...(byDistrict.get(key) ?? []), commune])
  }

  return (
    <div className="max-w-4xl">
      <BackLink href="/admin/geographie">Toutes les villes</BackLink>
      <div className="mt-6">
        <PageHeader eyebrow={city.province?.toUpperCase() ?? 'PLATEFORME'} title={city.name} description={city.kind === 'cite' ? 'Cité en cours de transformation en ville, ou localité ajoutée.' : 'Ville (entité administrative).'} />
      </div>

      <section className="mb-5 rounded-xl border border-border bg-card p-5">
        <AddCommuneForm cityId={city.id} />
      </section>

      {(communes ?? []).length === 0 ? (
        <p className="rounded-xl border border-dashed border-border p-6 text-sm text-muted-foreground">Aucune commune enregistrée. Les utilisateurs peuvent choisir la ville seule.</p>
      ) : (
        [...byDistrict.entries()].map(([district, list]) => (
          <section key={district} className="mb-5 rounded-xl border border-border bg-card p-5">
            {district && <h2 className="mb-2 text-sm font-bold tracking-wide text-muted-foreground">DISTRICT {district.toUpperCase()}</h2>}
            <ul className="divide-y divide-border">
              {(list ?? []).map((commune) => (
                <li key={commune.id} className="py-3">
                  <div className="mb-1 flex items-center justify-between gap-3">
                    <span className="font-semibold">{commune.name}</span>
                    <span className="text-sm text-muted-foreground">{commune.quartiers_count ?? 0} quartier{(commune.quartiers_count ?? 0) > 1 ? 's' : ''}</span>
                  </div>
                  <QuartiersEditor communeId={commune.id} communeName={commune.name} />
                </li>
              ))}
            </ul>
          </section>
        ))
      )}
    </div>
  )
}
