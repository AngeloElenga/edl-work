import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowLeft, SearchX } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { CertificateView } from '@/components/trainings/certificate-view'
import { serverData } from '@/lib/server/api'
import { certificateQr } from '@/lib/server/origin'
import type { Certificate } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Vérification d’attestation', robots: { index: false } }

export default async function CertificatePage({ params }: { params: Promise<{ code: string }> }) {
  const { code } = await params
  const certificate = await serverData<Certificate>(`/certificates/${encodeURIComponent(code)}`, { auth: false })

  return (
    <div className="container-site max-w-3xl py-12">
      <Link href="/attestations" className="inline-flex items-center gap-2 text-sm font-semibold text-primary print:hidden"><ArrowLeft size={16} /> Vérifier un autre code</Link>
      <div className="mt-6">
        {certificate
          ? <CertificateView certificate={certificate} qr={await certificateQr(certificate.code)} />
          : <EmptyState icon={SearchX} title="Aucune attestation ne correspond à ce code">Vérifiez la saisie : le code a la forme ATT-XXXX-XXXX. En cas de doute, contactez l’organisme qui l’a délivrée.</EmptyState>}
      </div>
    </div>
  )
}
