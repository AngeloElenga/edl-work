import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { PageHeader } from '@/components/espace/page-header'
import { BackLink } from '@/components/espace/ui'
import { DisputeView, OpenDisputeForm } from '@/components/services/espace/dispute'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import { getContract } from '@/lib/server/services'
import { getCurrentUser } from '@/lib/server/session'
import type { Dispute } from '@/lib/types/services'

export const metadata: Metadata = { title: 'Litige' }

export default async function DisputePage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params
  const [contract, user] = await Promise.all([getContract(id), getCurrentUser()])
  if (!contract || !user) notFound()

  const dispute = await serverData<Dispute | null>(`/contracts/${contract.id}/dispute`)
  const showForm = contract.can.open_dispute && (!dispute || !['open', 'mediation'].includes(dispute.status))
  const mine = dispute?.opened_by.side === contract.role && dispute.opened_by.full_name === user.full_name

  return (
    <div className="max-w-4xl">
      <div className="mb-5"><BackLink href={`/espace/contrats/${contract.id}`}>Retour au contrat</BackLink></div>
      <PageHeader eyebrow={`CONTRAT · ${contract.reference}`} title={showForm ? 'Ouvrir un litige' : `Litige ${dispute?.reference ?? ''}`} description={contract.title} />
      {showForm ? (
        <section className="rounded-xl border border-border bg-card p-5 sm:p-6"><OpenDisputeForm contract={contract} /></section>
      ) : dispute ? (
        <DisputeView dispute={dispute} canWithdraw={mine} />
      ) : (
        <Alert tone="info">Aucun litige sur ce contrat. Un litige s’ouvre sur un contrat en cours, ou dans les 30 jours après sa fin.</Alert>
      )}
    </div>
  )
}
