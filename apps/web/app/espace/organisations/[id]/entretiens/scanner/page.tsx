import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { BackLink } from '@/components/espace/ui'
import { QrScanner } from '@/components/recruitment/qr-scanner'
import { roleAtLeast } from '@/lib/organizations'
import { getManagedOrganization } from '@/lib/server/organization'

export const metadata: Metadata = { title: 'Scanner la présence' }

export default async function ScannerPage({ params }: { params: Promise<{ id: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  if (!roleAtLeast(organization.my_role, 'recruiter')) notFound()

  return (
    <>
      <BackLink href={`/espace/organisations/${organization.id}/entretiens`}>Retour aux entretiens</BackLink>
      <h2 className="mt-5 text-xl font-bold">Scanner le QR de présence</h2>
      <p className="mb-5 mt-1 max-w-xl text-sm text-muted-foreground">Le candidat affiche son QR depuis « Mes entretiens ». Il est valable une heure avant ou après l’entretien, et ne fonctionne qu’une fois.</p>
      <QrScanner />
    </>
  )
}
