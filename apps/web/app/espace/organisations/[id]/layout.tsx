import { notFound } from 'next/navigation'
import { BadgeCheck } from 'lucide-react'
import { OrganizationLogo } from '@/components/jobs/organization-logo'
import { OrganizationTabs, type OrganizationTab } from '@/components/organizations/organization-tabs'
import { roleAtLeast } from '@/lib/organizations'
import { getManagedOrganization } from '@/lib/server/organization'
import { getFeatures } from '@/lib/server/session'

export default async function OrganizationLayout({ params, children }: { params: Promise<{ id: string }>; children: React.ReactNode }) {
  const { id } = await params
  const [organization, features] = await Promise.all([getManagedOrganization(id), getFeatures()])
  if (!organization) notFound()

  const base = `/espace/organisations/${organization.id}`
  const admin = roleAtLeast(organization.my_role, 'admin')
  const recruiter = roleAtLeast(organization.my_role, 'recruiter')
  const tabs: OrganizationTab[] = [
    { href: base, label: 'Aperçu', exact: true },
    ...(recruiter && features.jobs ? [{ href: `${base}/offres`, label: 'Offres' }, { href: `${base}/entretiens`, label: 'Entretiens' }] : []),
    // Formations : les formateurs (simples membres) y voient leurs formations.
    ...(features.trainings ? [{ href: `${base}/formations`, label: 'Formations' }] : []),
    { href: `${base}/equipe`, label: 'Équipe' },
    ...(admin ? [{ href: `${base}/profil`, label: 'Profil' }, { href: `${base}/verification`, label: 'Vérification' }] : []),
  ]

  return (
    <>
      <div className="flex flex-wrap items-center gap-4">
        <OrganizationLogo name={organization.name} url={organization.logo_url} className="size-14" />
        <div className="min-w-0 flex-1">
          <p className="text-xs font-bold tracking-[.13em] text-primary">{organization.type === 'training_organization' ? 'ORGANISME DE FORMATION' : 'ORGANISATION'} · {organization.my_role_label?.toUpperCase()}</p>
          <h1 className="mt-1 flex items-center gap-2 text-2xl font-bold tracking-tight sm:text-3xl">
            {organization.name}
            {organization.verified && <BadgeCheck size={22} className="text-primary" aria-label="Organisation vérifiée" />}
          </h1>
        </div>
      </div>
      <div className="mt-5"><OrganizationTabs tabs={tabs} /></div>
      <div className="mt-6">{children}</div>
    </>
  )
}
