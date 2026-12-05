import type { Metadata } from 'next'
import { redirect } from 'next/navigation'
import { PageHeader } from '@/components/espace/page-header'
import { QrScanner } from '@/components/recruitment/qr-scanner'
import { getCurrentUser } from '@/lib/server/session'

export const metadata: Metadata = { title: 'Pointer les présences' }

export default async function TeachingAttendancePage() {
  const user = await getCurrentUser()
  if (!user?.capabilities.teach) redirect('/espace')

  return (
    <div className="max-w-3xl">
      <PageHeader
        eyebrow="ENSEIGNEMENT"
        title="Pointer les présences"
        description="Scannez le QR que l’apprenant affiche depuis « Mes formations ». Il est valable pendant la séance (dès une heure avant), une seule fois. Seuls les formateurs et gestionnaires de la formation peuvent pointer."
      />
      <QrScanner mode="session" />
    </div>
  )
}
