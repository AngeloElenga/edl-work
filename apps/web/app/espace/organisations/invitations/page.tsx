import type { Metadata } from 'next'
import { PageHeader } from '@/components/espace/page-header'
import { InvitationList } from '@/components/organizations/invitation-list'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import type { OrganizationInvitation } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Invitations reçues' }

export default async function InvitationsPage() {
  const invitations = await serverData<OrganizationInvitation[]>('/me/invitations')

  return (
    <>
      <PageHeader eyebrow="RECRUTEMENT" title="Invitations reçues" description="Les organisations qui vous invitent à rejoindre leur équipe." />
      {invitations ? <InvitationList invitations={invitations} /> : <Alert tone="error">Les invitations ne peuvent pas être chargées pour le moment.</Alert>}
    </>
  )
}
