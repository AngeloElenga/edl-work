import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { LogoEditor } from '@/components/organizations/logo-editor'
import { OrganizationForm } from '@/components/organizations/organization-form'
import { roleAtLeast } from '@/lib/organizations'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import type { City } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Profil de l’organisation' }

export default async function OrganizationProfilePage({ params }: { params: Promise<{ id: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  if (!roleAtLeast(organization.my_role, 'admin')) notFound()
  const cities = await serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 })

  return (
    <div className="max-w-3xl space-y-5">
      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="mb-4 text-lg font-bold">Logo</h2>
        <LogoEditor organizationId={organization.id} name={organization.name} url={organization.logo_url} />
      </section>
      <OrganizationForm organization={organization} cities={cities ?? []} />
    </div>
  )
}
