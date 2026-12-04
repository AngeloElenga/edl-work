import type { Metadata } from 'next'
import { TeamManager } from '@/components/organizations/team-manager'
import { Alert } from '@/components/ui/alert'
import { roleAtLeast } from '@/lib/organizations'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import type { OrganizationInvitation, OrganizationMember } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Équipe' }

export default async function TeamPage({ params }: { params: Promise<{ id: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  const [members, invitations] = await Promise.all([
    serverData<OrganizationMember[]>(`/organizations/${organization.id}/members`),
    roleAtLeast(organization.my_role, 'admin') ? serverData<OrganizationInvitation[]>(`/organizations/${organization.id}/invitations`) : Promise.resolve([]),
  ])

  if (!members) return <Alert tone="error">L’équipe ne peut pas être chargée pour le moment.</Alert>
  return <TeamManager organization={organization} members={members} invitations={invitations ?? []} />
}
