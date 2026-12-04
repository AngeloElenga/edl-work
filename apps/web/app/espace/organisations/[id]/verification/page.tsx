import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { VerificationManager } from '@/components/organizations/verification-manager'
import { Alert } from '@/components/ui/alert'
import { roleAtLeast } from '@/lib/organizations'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import type { OrganizationDocument } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Vérification' }

export default async function VerificationPage({ params }: { params: Promise<{ id: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  if (!roleAtLeast(organization.my_role, 'admin')) notFound()
  const documents = await serverData<OrganizationDocument[]>(`/organizations/${organization.id}/documents`)

  return documents ? <VerificationManager organization={organization} documents={documents} /> : <Alert tone="error">Les justificatifs ne peuvent pas être chargés pour le moment.</Alert>
}
