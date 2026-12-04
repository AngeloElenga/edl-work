import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { Download, ExternalLink, FileText } from 'lucide-react'
import { ReasonAction } from '@/components/admin/reason-action'
import { BackLink, Section } from '@/components/espace/ui'
import { formatDate } from '@/lib/format'
import { LEGAL_FORMS, SECTORS } from '@/lib/organizations'
import { serverData } from '@/lib/server/api'
import { getCurrentUser } from '@/lib/server/session'
import type { OrganizationDetail, OrganizationDocument } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Dossier de vérification' }

export default async function VerificationDossierPage({ params }: { params: Promise<{ id: string }> }) {
  const [me, dossier] = await Promise.all([
    getCurrentUser(),
    serverData<{ organization: OrganizationDetail; documents: OrganizationDocument[] }>(`/admin/organizations/${encodeURIComponent((await params).id)}`),
  ])
  if (!me || !dossier) notFound()
  const { organization, documents } = dossier
  const pending = organization.verification.status === 'pending'

  return (
    <>
      <BackLink href="/admin/verifications">Retour à la file</BackLink>
      <div className="mt-5 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold">{organization.name}</h1>
          <p className="mt-1 text-sm text-muted-foreground">{organization.type_label} · {organization.registration_label}</p>
        </div>
        <span className="rounded-full bg-secondary px-3 py-1.5 text-xs font-semibold text-primary">{organization.verification.status_label}</span>
      </div>

      <div className="mt-6 grid items-start gap-5 xl:grid-cols-2">
        <Section title="Informations déclarées">
          <dl className="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
            <dt className="text-muted-foreground">Raison sociale</dt><dd>{organization.legal_name ?? '—'}</dd>
            <dt className="text-muted-foreground">Forme</dt><dd>{LEGAL_FORMS.find((item) => item.value === organization.legal_form)?.label ?? '—'}</dd>
            <dt className="text-muted-foreground">RCCM</dt><dd className="font-mono">{organization.rccm ?? '—'}</dd>
            <dt className="text-muted-foreground">ID NAT</dt><dd className="font-mono">{organization.id_nat ?? '—'}</dd>
            <dt className="text-muted-foreground">NIF</dt><dd className="font-mono">{organization.nif ?? '—'}</dd>
            <dt className="text-muted-foreground">Secteur</dt><dd>{organization.sector ? SECTORS[organization.sector] : '—'}</dd>
            <dt className="text-muted-foreground">Adresse</dt><dd>{[organization.location.address, organization.location.quartier, organization.location.commune].filter(Boolean).join(', ') || '—'}</dd>
            <dt className="text-muted-foreground">Contact</dt><dd className="break-all">{[organization.phone, organization.email].filter(Boolean).join(' · ') || '—'}</dd>
            <dt className="text-muted-foreground">Créée sur la plateforme</dt><dd>{formatDate(organization.created_at)}</dd>
          </dl>
          <Link href={`/entreprises/${organization.slug}`} target="_blank" className="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">Fiche publique <ExternalLink size={14} /></Link>
        </Section>

        <Section title="Justificatifs">
          <ul className="mt-4 flex flex-col gap-2">
            {documents.length === 0 && <li className="text-sm text-muted-foreground">Aucun document.</li>}
            {documents.map((document) => (
              <li key={document.id} className="flex items-center gap-3 rounded-lg border border-border p-3 text-sm">
                <FileText size={17} className="shrink-0 text-primary" />
                <div className="min-w-0 flex-1"><p className="font-semibold">{document.type_label}</p><p className="truncate text-xs text-muted-foreground">{document.original_name} · {formatDate(document.uploaded_at)}</p></div>
                <a href={`/bff/organizations/${organization.id}/documents/${document.id}`} target="_blank" aria-label="Ouvrir" className="rounded-lg p-2 text-muted-foreground hover:bg-muted hover:text-primary"><Download size={16} /></a>
              </li>
            ))}
          </ul>
          {pending && me.permissions.includes('organizations.verify') && (
            <div className="mt-5 flex flex-wrap gap-2 border-t border-border pt-4">
              <ReasonAction label="Accorder le badge" title="Accorder la vérification" endpoint={`/admin/organizations/${organization.id}/verification/approve`} field="note" required={false} />
              <ReasonAction label="Refuser" title="Refuser la vérification" description="Le motif sera visible par l’organisation, pour qu’elle corrige son dossier." endpoint={`/admin/organizations/${organization.id}/verification/reject`} tone="danger" />
            </div>
          )}
        </Section>

        {me.permissions.includes('organizations.manage') && (
          <Section title="Sanction">
            <div className="mt-4">
              {organization.status === 'suspended'
                ? <ReasonAction label="Réactiver l’organisation" title="Réactiver l’organisation" endpoint={`/admin/organizations/${organization.id}/reactivate`} minLength={5} />
                : <ReasonAction label="Suspendre l’organisation" title="Suspendre l’organisation" description="Elle disparaît de l’annuaire et ses offres ne sont plus visibles." endpoint={`/admin/organizations/${organization.id}/suspend`} tone="danger" />}
            </div>
          </Section>
        )}
      </div>
    </>
  )
}
