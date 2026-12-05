import type { Metadata } from 'next'
import Link from 'next/link'
import { Award, ExternalLink } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDate } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import type { Certificate } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Mes attestations' }

export default async function MyCertificatesPage() {
  const certificates = await serverData<Certificate[]>('/me/certificates')

  return (
    <>
      <PageHeader eyebrow="FORMATION" title="Mes attestations" description="Chaque attestation se vérifie en ligne avec son code ou son QR code : partagez le lien à un recruteur." />
      {!certificates && <Alert tone="error">Vos attestations ne peuvent pas être chargées pour le moment.</Alert>}
      {certificates?.length === 0 && <EmptyState icon={Award} title="Pas encore d’attestation">Elles apparaissent ici dès qu’un organisme vous en délivre une.</EmptyState>}
      {certificates && certificates.length > 0 && (
        <ul className="grid grid-cols-1 gap-4 md:grid-cols-2">
          {certificates.map((certificate) => (
            <li key={certificate.code} className="flex flex-col rounded-xl border border-border bg-card p-5">
              <div className="flex items-start justify-between gap-3">
                <Award className="shrink-0 text-primary" />
                <Badge tone={certificate.valid ? 'success' : 'danger'}>{certificate.status_label}</Badge>
              </div>
              <p className="mt-4 text-xs font-bold tracking-wider text-primary">{certificate.type_label.toUpperCase()}</p>
              <h2 className="mt-1 font-bold">{certificate.course_title}</h2>
              <p className="mt-1 text-sm text-muted-foreground">{certificate.issuer.name} · {formatDate(certificate.issued_at)}{certificate.result ? ` · ${certificate.result}` : ''}</p>
              <p className="mt-3 font-mono text-sm">{certificate.code}</p>
              <Link href={`/attestations/${certificate.code}`} className="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">Voir, imprimer et partager <ExternalLink size={14} /></Link>
            </li>
          ))}
        </ul>
      )}
    </>
  )
}
