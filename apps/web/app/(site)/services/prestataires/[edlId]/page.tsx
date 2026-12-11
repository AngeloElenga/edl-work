import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowLeft, BadgeCheck, Briefcase, CalendarDays, ExternalLink, MapPin, Route, Wifi } from 'lucide-react'
import { ReportProfile } from '@/components/common/report-profile'
import { Avatar } from '@/components/espace/avatar'
import { InviteProvider } from '@/components/services/invite-provider'
import { Rating, Stars } from '@/components/services/rating'
import { formatDate, formatMoney } from '@/lib/format'
import { mediaUrl } from '@/lib/media'
import { serverApi, serverData } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { ProviderProfile, ServiceReview } from '@/lib/types/services'

type Props = { params: Promise<{ edlId: string }> }

const getProvider = (edlId: string) => serverData<ProviderProfile>(`/providers/${encodeURIComponent(edlId)}`, { auth: false, revalidate: 60 })

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const provider = await getProvider((await params).edlId)
  return provider ? { title: `${provider.full_name} — ${provider.headline}`, description: provider.bio ?? provider.headline } : { title: 'Prestataire introuvable' }
}

export default async function ProviderPage({ params }: Props) {
  const { edlId } = await params
  const [provider, user, features] = await Promise.all([getProvider(edlId), getCurrentUser(), getFeatures()])
  if (!provider || !features.services) notFound()

  const reviews = await serverApi<{ data: ServiceReview[] }>(`/providers/${encodeURIComponent(edlId)}/reviews`, { auth: false, revalidate: 60 })
  const self = user?.edl_id === provider.edl_id

  return (
    <div className="container-site py-12">
      <Link href="/services/prestataires" className="inline-flex items-center gap-2 text-sm font-semibold text-primary"><ArrowLeft size={16} /> Retour aux prestataires</Link>
      <div className="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-[2fr_1fr]">
        <article className="rounded-xl border border-border bg-card p-7">
          <div className="flex flex-wrap items-start gap-5">
            <Avatar name={provider.full_name} url={provider.avatar_url} />
            <div className="min-w-0 flex-1">
              <h1 className="flex items-center gap-2 text-3xl font-bold">{provider.full_name}{provider.trust_level >= 3 && <BadgeCheck className="text-primary" aria-label="Identité contrôlée" />}</h1>
              <p className="mt-1 text-lg text-muted-foreground">{provider.headline}</p>
              <div className="mt-3"><Rating average={provider.rating.average} count={provider.rating.count} /></div>
            </div>
          </div>
          <div className="mt-6 flex flex-wrap gap-2">
            {provider.categories.map((category) => <Link key={category.id} href={`/services/prestataires?category_id=${category.id}`} className="rounded-md bg-secondary px-3 py-1 text-xs font-semibold text-primary">{category.name}</Link>)}
          </div>
          {provider.bio && (
            <div className="mt-8 border-t border-border pt-7">
              <h2 className="text-xl font-bold">Présentation</h2>
              <p className="mt-3 whitespace-pre-line leading-7 text-muted-foreground">{provider.bio}</p>
            </div>
          )}
          {provider.skills.length > 0 && (
            <div className="mt-8 border-t border-border pt-7">
              <h2 className="text-xl font-bold">Compétences</h2>
              <div className="mt-4 flex flex-wrap gap-2">{provider.skills.map((skill) => <span key={skill} className="rounded-md bg-secondary px-2.5 py-1.5 text-xs font-medium text-primary">{skill}</span>)}</div>
            </div>
          )}
          {provider.portfolio.length > 0 && (
            <div className="mt-8 border-t border-border pt-7">
              <h2 className="text-xl font-bold">Réalisations</h2>
              <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                {provider.portfolio.map((item) => {
                  const image = mediaUrl(item.image_url)
                  return (
                    <figure key={item.id} className="overflow-hidden rounded-xl border border-border">
                      {/* eslint-disable-next-line @next/next/no-img-element */}
                      {image && <img src={image} alt={item.title} loading="lazy" className="aspect-[4/3] w-full object-cover" />}
                      <figcaption className="p-4">
                        <p className="font-semibold">{item.title}</p>
                        {item.completed_on && <p className="mt-0.5 text-xs text-muted-foreground">{formatDate(item.completed_on, { month: 'long', year: 'numeric' })}</p>}
                        {item.description && <p className="mt-2 text-sm leading-6 text-muted-foreground">{item.description}</p>}
                        {item.url && <a href={item.url} target="_blank" rel="noopener noreferrer nofollow" className="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-primary">Voir <ExternalLink size={13} /></a>}
                      </figcaption>
                    </figure>
                  )
                })}
              </div>
            </div>
          )}
          <div className="mt-8 border-t border-border pt-7">
            <h2 className="text-xl font-bold">Avis de clients</h2>
            <p className="mt-1 text-sm text-muted-foreground">Seuls les clients ayant conclu un contrat sur la plateforme peuvent évaluer.</p>
            {reviews?.data.length ? (
              <ul className="mt-4 space-y-4">
                {reviews.data.map((review) => (
                  <li key={review.id} className="rounded-xl border border-border p-4">
                    <div className="flex flex-wrap items-center justify-between gap-2"><Stars value={review.rating} /><span className="text-xs text-muted-foreground">{review.author} · {formatDate(review.created_at)}</span></div>
                    {review.contract_title && <p className="mt-2 text-xs font-semibold text-muted-foreground">{review.contract_title}</p>}
                    {review.comment && <p className="mt-2 text-sm leading-6">{review.comment}</p>}
                  </li>
                ))}
              </ul>
            ) : <p className="mt-4 text-sm text-muted-foreground">Pas encore d’avis publié.</p>}
          </div>
          <div className="mt-8 border-t border-border pt-5"><ReportProfile edlId={provider.edl_id} name={provider.full_name} /></div>
        </article>

        <aside className="space-y-5 lg:sticky lg:top-24">
          <section className="rounded-xl border border-border bg-card p-6">
            <p className="text-sm text-muted-foreground">Tarif indicatif</p>
            <p className="mt-1 text-2xl font-bold">{provider.rate ? `${formatMoney(provider.rate.amount, provider.rate.currency)} ${provider.rate.unit_label}` : 'Sur devis'}</p>
            <ul className="mt-5 space-y-3 text-sm">
              <li className="flex items-center gap-2.5"><span className={`size-2.5 rounded-full ${provider.availability === 'available' ? 'bg-emerald-500' : provider.availability === 'busy' ? 'bg-amber-500' : 'bg-muted-foreground'}`} />{provider.availability_label}</li>
              {provider.location && <li className="flex items-center gap-2.5"><MapPin size={17} className="text-primary" />{provider.location}</li>}
              {provider.travel_radius_km && <li className="flex items-center gap-2.5"><Route size={17} className="text-primary" />Se déplace jusqu’à {provider.travel_radius_km} km</li>}
              {provider.works_remotely && <li className="flex items-center gap-2.5"><Wifi size={17} className="text-primary" />Travaille aussi à distance</li>}
              <li className="flex items-center gap-2.5"><Briefcase size={17} className="text-primary" />{provider.completed_contracts} mission{provider.completed_contracts > 1 ? 's' : ''} terminée{provider.completed_contracts > 1 ? 's' : ''} sur la plateforme</li>
              {provider.years_experience !== null && <li className="flex items-center gap-2.5"><CalendarDays size={17} className="text-primary" />{provider.years_experience} an{provider.years_experience > 1 ? 's' : ''} d’expérience</li>}
            </ul>
            <div className="mt-6 border-t border-border pt-5">
              {self ? (
                <Link href="/espace/prestations/profil" className="font-semibold text-primary">Modifier mon profil</Link>
              ) : user && user.capabilities.hire_services ? (
                <InviteProvider edlId={provider.edl_id} name={provider.full_name} />
              ) : !user ? (
                <Link href={`/connexion?redirect=${encodeURIComponent(`/services/prestataires/${provider.edl_id}`)}`} className="font-semibold text-primary">Se connecter pour inviter ce prestataire</Link>
              ) : null}
            </div>
          </section>
        </aside>
      </div>
    </div>
  )
}
