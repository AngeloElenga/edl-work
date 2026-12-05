import type { Metadata } from 'next'
import Link from 'next/link'
import { AddCityForm } from '@/components/admin/geo-forms'
import { PageHeader } from '@/components/espace/page-header'
import { Section } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { citiesByProvince } from '@/lib/geo'
import { serverData } from '@/lib/server/api'
import type { City, Province } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Villes et quartiers' }

export default async function GeographyAdminPage() {
  const [provinces, cities] = await Promise.all([
    serverData<Province[]>('/geo/provinces', { auth: false }),
    serverData<City[]>('/geo/cities', { auth: false }),
  ])

  if (!provinces || !cities) {
    return <Alert tone="error">Le référentiel ne peut pas être chargé pour le moment.</Alert>
  }

  return (
    <>
      <PageHeader
        eyebrow="PLATEFORME"
        title="Villes et quartiers"
        description={`${provinces.length} provinces, ${cities.length} villes et cités. Complétez les communes et quartiers au fur et à mesure ; une localité absente peut toujours être saisie librement par les utilisateurs.`}
      />
      <div className="grid grid-cols-1 gap-5 xl:grid-cols-[1fr_380px]">
        <div className="space-y-4">
          {citiesByProvince(cities).map((group) => (
            <section key={group.province} className="rounded-xl border border-border bg-card p-5">
              <h2 className="text-sm font-bold tracking-wide text-muted-foreground">{group.province.toUpperCase()}</h2>
              <ul className="mt-3 divide-y divide-border">
                {group.cities.map((city) => (
                  <li key={city.id}>
                    <Link href={`/admin/geographie/${city.id}`} className="flex items-center justify-between gap-3 py-2.5 text-sm hover:text-primary">
                      <span className="font-semibold">
                        {city.name}
                        {city.is_capital && <span className="ml-2 rounded-full bg-secondary px-2 py-0.5 text-xs font-medium text-primary">chef-lieu</span>}
                        {city.kind === 'cite' && <span className="ml-2 rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">cité</span>}
                      </span>
                      <span className="text-muted-foreground">{city.communes_count ?? 0} commune{(city.communes_count ?? 0) > 1 ? 's' : ''}</span>
                    </Link>
                  </li>
                ))}
              </ul>
            </section>
          ))}
        </div>
        <div>
          <Section title="Ajouter une ville ou une cité">
            <div className="mt-4"><AddCityForm provinces={provinces} /></div>
          </Section>
        </div>
      </div>
    </>
  )
}
