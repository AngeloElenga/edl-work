import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight, BadgeCheck, FileSignature, Handshake, Search, ShieldCheck } from 'lucide-react'
import { DiscoverPage } from '@/components/common/discover-page'
import { CategoryIcon } from '@/components/services/category-icon'
import { ServiceSearchForm } from '@/components/services/filters'
import { MissionCard } from '@/components/services/mission-card'
import { ProviderCard } from '@/components/services/provider-card'
import { DISCOVER } from '@/lib/discover'
import { serverApi, serverData } from '@/lib/server/api'
import { getServiceCategories } from '@/lib/server/services'
import { getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { City } from '@/lib/types/jobs'
import type { MissionCard as Mission, ProviderCard as Provider } from '@/lib/types/services'

export const metadata: Metadata = { title: DISCOVER['services'].meta, description: 'Missions de sous-traitance et prestataires vérifiés dans toute la RDC : devis comparables, contrat numérique, suivi par étapes.' }

const STEPS = [
  { icon: Search, title: 'Publiez votre besoin', text: 'Décrivez la mission, le lieu et votre budget. Invitez des prestataires ou laissez-les venir.' },
  { icon: FileSignature, title: 'Comparez les devis', text: 'Prix, délais, étapes, garanties et avis : côte à côte, avec la correspondance expliquée.' },
  { icon: Handshake, title: 'Signez et suivez', text: 'Un contrat numérique signé par les deux parties, des livraisons validées étape par étape.' },
  { icon: ShieldCheck, title: 'Un recours si besoin', text: 'Messages conservés, preuves et médiation de l’équipe en cas de désaccord.' },
]

export default async function ServicesPage() {
  const features = await getFeatures()
  if (!features.services) return <DiscoverPage kind="services" />

  const [categories, missions, providers, cities] = await Promise.all([
    getServiceCategories(),
    serverApi<Paginated<Mission>>('/missions?per_page=6'),
    serverApi<Paginated<Provider>>('/providers?per_page=3', { auth: false, revalidate: 300 }),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
  ])

  return (
    <>
      <section className="bg-secondary py-14">
        <div className="container-site">
          <p className="text-xs font-bold tracking-[.15em] text-primary">SERVICES</p>
          <h1 className="mt-3 max-w-3xl text-balance text-4xl font-bold tracking-tight sm:text-5xl">{DISCOVER['services'].title}</h1>
          <p className="mt-3 max-w-2xl text-lg text-muted-foreground">Confiez vos travaux et vos projets à des prestataires de toute la RDC, ou trouvez des missions qui correspondent à votre savoir-faire.</p>
          <ServiceSearchForm base="/services/missions" filters={{}} cities={cities ?? []} placeholder="Mission, métier ou compétence" />
          <div className="mt-5 flex flex-wrap gap-3 text-sm">
            <Link href="/espace/missions/nouvelle" className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 font-semibold text-primary-foreground">Publier une mission <ArrowRight size={16} /></Link>
            <Link href="/espace/prestations/profil" className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-4 py-2.5 font-semibold">Proposer mes services</Link>
            <Link href="/services/prestataires" className="inline-flex items-center gap-2 px-2 py-2.5 font-semibold text-primary">Trouver un prestataire <ArrowRight size={16} /></Link>
          </div>
        </div>
      </section>

      <section className="container-site py-12">
        <h2 className="text-2xl font-bold">Domaines</h2>
        <div className="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
          {(categories ?? []).map((category) => (
            <Link key={category.id} href={`/services/missions?category_id=${category.id}`} className="flex items-center gap-3 rounded-xl border border-border bg-card p-4 hover:border-primary/40 hover:shadow-sm">
              <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"><CategoryIcon name={category.icon} /></span>
              <span className="min-w-0">
                <span className="block text-sm font-bold leading-tight">{category.name}</span>
                <span className="mt-0.5 block text-xs text-muted-foreground">{category.open_missions ?? 0} mission{(category.open_missions ?? 0) > 1 ? 's' : ''} · {category.providers ?? 0} prestataire{(category.providers ?? 0) > 1 ? 's' : ''}</span>
              </span>
            </Link>
          ))}
        </div>
      </section>

      <section className="container-site pb-12">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <h2 className="text-2xl font-bold">Missions récentes</h2>
          <Link href="/services/missions" className="text-sm font-semibold text-primary">Toutes les missions <ArrowRight size={14} className="inline" /></Link>
        </div>
        {missions?.data.length ? (
          <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">{missions.data.map((mission) => <MissionCard key={mission.id} mission={mission} />)}</div>
        ) : (
          <p className="mt-4 text-sm text-muted-foreground">Aucune mission ouverte pour le moment. <Link href="/espace/missions/nouvelle" className="font-semibold text-primary">Publiez la première</Link>.</p>
        )}
      </section>

      <section className="bg-secondary/60 py-12">
        <div className="container-site">
          <h2 className="text-2xl font-bold">Comment ça marche</h2>
          <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {STEPS.map(({ icon: Icon, title, text }, index) => (
              <div key={title} className="rounded-xl border border-border bg-card p-5">
                <span className="flex size-10 items-center justify-center rounded-lg bg-primary text-primary-foreground"><Icon size={19} /></span>
                <p className="mt-4 text-xs font-bold text-primary">ÉTAPE {index + 1}</p>
                <h3 className="mt-1 font-bold">{title}</h3>
                <p className="mt-2 text-sm leading-6 text-muted-foreground">{text}</p>
              </div>
            ))}
          </div>
          <p className="mt-5 text-xs leading-5 text-muted-foreground">Le règlement se fait directement entre le client et le prestataire, jalon par jalon : la plateforme n’encaisse aucune somme. Chaque règlement est déclaré par le client et confirmé par le prestataire.</p>
        </div>
      </section>

      {providers?.data.length ? (
        <section className="container-site py-12">
          <div className="flex flex-wrap items-end justify-between gap-3">
            <h2 className="flex items-center gap-2 text-2xl font-bold"><BadgeCheck className="text-primary" />Prestataires les mieux notés</h2>
            <Link href="/services/prestataires" className="text-sm font-semibold text-primary">Tous les prestataires <ArrowRight size={14} className="inline" /></Link>
          </div>
          <div className="mt-6 grid grid-cols-1 gap-5 md:grid-cols-3">{providers.data.map((provider) => <ProviderCard key={provider.edl_id} provider={provider} />)}</div>
        </section>
      ) : null}
    </>
  )
}
