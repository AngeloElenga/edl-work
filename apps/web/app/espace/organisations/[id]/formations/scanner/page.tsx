import type { Metadata } from 'next'
import { BackLink } from '@/components/espace/ui'
import { QrScanner } from '@/components/recruitment/qr-scanner'
import { getManagedOrganization } from '@/lib/server/organization'

export const metadata: Metadata = { title: 'Scanner la présence' }

export default async function TrainingScannerPage({ params }: { params: Promise<{ id: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!

  return (
    <>
      <BackLink href={`/espace/organisations/${organization.id}/formations`}>Formations</BackLink>
      <h2 className="mt-5 text-xl font-bold">Scanner la présence à une séance</h2>
      <p className="mb-5 mt-1 max-w-xl text-sm text-muted-foreground">L’apprenant affiche son QR depuis « Mes formations ». Il est valable pendant la séance (dès une heure avant), une seule fois. Réservé aux formateurs et gestionnaires de la formation.</p>
      <QrScanner mode="session" />
    </>
  )
}
