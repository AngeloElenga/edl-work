import type { Metadata } from 'next'
import { redirect } from 'next/navigation'
import { PageHeader } from '@/components/espace/page-header'
import { QrScanner } from '@/components/recruitment/qr-scanner'
import { getCurrentUser, getFeatures } from '@/lib/server/session'

export const metadata: Metadata = { title: 'Pointer mon arrivée' }

export default async function CheckInPage() {
  const [user, features] = await Promise.all([getCurrentUser(), getFeatures()])
  if (!user?.capabilities.provide || !features.services) redirect('/espace')

  return (
    <div className="max-w-3xl">
      <PageHeader
        eyebrow="PRESTATIONS"
        title="Pointer mon arrivée sur une mission"
        description="En arrivant sur le lieu de la mission, scannez le QR code que le client affiche depuis son contrat. Votre arrivée est enregistrée dans le contrat et le client est prévenu."
      />
      <QrScanner mode="mission" />
    </div>
  )
}
