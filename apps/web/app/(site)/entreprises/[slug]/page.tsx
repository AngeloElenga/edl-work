import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowLeft, BadgeCheck, Globe, Mail, MapPin, Phone } from 'lucide-react'
import { JobCard } from '@/components/jobs/job-card'
import { OrganizationLogo } from '@/components/jobs/organization-logo'
import { ReportOrganization } from '@/components/organizations/report-organization'
import { Badge } from '@/components/ui/badge'
import { serverApi, serverData } from '@/lib/server/api'
import { getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { Job } from '@/lib/types/jobs'
import type { Organization } from '@/lib/types/user'

type Props = { params: Promise<{ slug: string }> }

const getOrganization = (slug: string) => serverData<Organization>(`/organizations/${encodeURIComponent(slug)}`, { auth: false, revalidate: 60 })

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const organization = await getOrganization((await params).slug)
  return organization ? { title: organization.name, description: organization.description?.slice(0, 160) } : { title: 'Organisation introuvable' }
}

export default async function OrganizationPage({ params }: Props) {
  const { slug } = await params
  const organization = await getOrganization(slug)
  if (!organization) notFound()

  const jobs = (await getFeatures()).jobs
    ? await serverApi<Paginated<Job>>(`/jobs?organization=${encodeURIComponent(slug)}&per_page=20`, { auth: false, revalidate: 60 })
    : null

  const contacts = [
    { icon: MapPin, value: [organization.location.address, organization.location.quartier, organization.location.commune].filter(Boolean).join(', ') },
    { icon: Phone, value: organization.phone, href: organization.phone ? `tel:${organization.phone}` : undefined },
    { icon: Mail, value: organization.email, href: organization.email ? `mailto:${organization.email}` : undefined },
    { icon: Globe, value: organization.website, href: organization.website ?? undefined },
  ].filter((item) => item.value)

  return (
    <div className="container-site py-8">
      <Link href="/entreprises" className="inline-flex items-center gap-1 text-sm font-medium text-muted-foreground hover:text-foreground">
        <ArrowLeft className="size-4" aria-hidden /> Toutes les organisations
      </Link>

      <header className="mt-4 flex flex-col gap-5 rounded-xl border border-border bg-card p-6 sm:flex-row sm:items-center">
        <OrganizationLogo name={organization.name} url={organization.logo_url} className="size-20" />
        <div className="min-w-0 flex-1">
          <h1 className="flex items-center gap-2 text-2xl font-bold tracking-tight sm:text-3xl">
            {organization.name}
            {organization.verified && <BadgeCheck className="size-6 text-primary" aria-label="Organisation vérifiée" />}
          </h1>
          <div className="mt-2 flex flex-wrap gap-1.5">
            <Badge tone="primary">{organization.type_label}</Badge>
            {organization.sector_label && <Badge>{organization.sector_label}</Badge>}
            {organization.verification_badge && <Badge tone="success">{organization.verification_badge}</Badge>}
            {organization.size_label && <Badge>{organization.size_label}</Badge>}
          </div>
        </div>
      </header>

      <div className="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_320px]">
        <div className="space-y-6">
          {organization.description && (
            <section className="rounded-xl border border-border bg-card p-6">
              <h2 className="text-lg font-semibold">À propos</h2>
              <p className="mt-2 whitespace-pre-line leading-relaxed text-foreground/85">{organization.description}</p>
            </section>
          )}
          {jobs && (
            <section>
              <h2 className="text-lg font-semibold">Offres ouvertes ({jobs.meta.total})</h2>
              <div className="mt-3 space-y-3">
                {jobs.data.length === 0 && <p className="text-sm text-muted-foreground">Aucune offre ouverte en ce moment.</p>}
                {jobs.data.map((job) => <JobCard key={job.id} job={job} />)}
              </div>
            </section>
          )}
        </div>

        <aside className="space-y-4">
          {contacts.length > 0 && (
            <ul className="space-y-3 rounded-xl border border-border bg-card p-5 text-sm">
              {contacts.map(({ icon: Icon, value, href }) => (
                <li key={value!} className="flex gap-2.5">
                  <Icon className="mt-0.5 size-4 shrink-0 text-primary" aria-hidden />
                  {href ? <a href={href} className="break-all hover:text-primary" rel="noopener noreferrer" target={href.startsWith('http') ? '_blank' : undefined}>{value}</a> : <span>{value}</span>}
                </li>
              ))}
            </ul>
          )}
          <ReportOrganization id={organization.id} name={organization.name} />
        </aside>
      </div>
    </div>
  )
}
