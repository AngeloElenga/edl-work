import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { FileText, Link2 } from 'lucide-react'
import { DisputeMediation } from '@/components/admin/dispute-mediation'
import { PageHeader } from '@/components/espace/page-header'
import { BackLink, Section } from '@/components/espace/ui'
import { Badge } from '@/components/ui/badge'
import { formatDate, formatDateTime, formatMoney } from '@/lib/format'
import { MILESTONE_TONES } from '@/lib/services'
import { serverData } from '@/lib/server/api'
import type { Contract, Dispute, ThreadMessage } from '@/lib/types/services'

export const metadata: Metadata = { title: 'Litige' }

export default async function AdminDisputePage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params
  const data = await serverData<{ dispute: Dispute; contract: Contract; contract_messages: ThreadMessage[] }>(`/admin/disputes/${encodeURIComponent(id)}`)
  if (!data) notFound()
  const { dispute, contract } = data

  return (
    <>
      <div className="mb-5"><BackLink href="/admin/litiges">Litiges</BackLink></div>
      <PageHeader eyebrow={`LITIGE · ${dispute.reference}`} title={contract.title}
        description={<span className="flex flex-wrap items-center gap-2"><Badge tone={dispute.status === 'resolved' || dispute.status === 'withdrawn' ? 'neutral' : 'danger'}>{dispute.status_label}</Badge><span>{dispute.reason_label}</span><span>Contrat {contract.reference} · {formatMoney(contract.amount, contract.currency)}</span></span>} />

      <div className="grid grid-cols-1 items-start gap-5 xl:grid-cols-[3fr_2fr]">
        <div className="space-y-5">
          <Section title="Exposé">
            <p className="mt-3 text-sm text-muted-foreground">Ouvert par {dispute.opened_by.full_name} ({dispute.opened_by.side === 'client' ? 'client' : 'prestataire'}) le {formatDateTime(dispute.created_at)}{dispute.milestone ? ` · jalon « ${dispute.milestone.title} »` : ''}</p>
            <dl className="mt-4 space-y-3 text-sm">
              <div><dt className="font-bold">Faits</dt><dd className="mt-1 whitespace-pre-line text-muted-foreground">{dispute.description}</dd></div>
              <div><dt className="font-bold">Solution souhaitée</dt><dd className="mt-1 whitespace-pre-line text-muted-foreground">{dispute.desired_outcome}</dd></div>
              {dispute.resolution && <div><dt className="font-bold">Décision ({dispute.outcome_label})</dt><dd className="mt-1 whitespace-pre-line">{dispute.resolution}</dd></div>}
            </dl>
          </Section>
          <DisputeMediation dispute={dispute} />
        </div>

        <div className="space-y-5">
          <Section title="Parties">
            <ul className="mt-3 space-y-2 text-sm">
              <li><span className="font-semibold">Client :</span> {contract.client?.full_name} ({contract.client?.edl_id}){contract.organization ? ` · ${contract.organization.name}` : ''}</li>
              <li><span className="font-semibold">Prestataire :</span> {contract.provider?.full_name} ({contract.provider?.edl_id})</li>
              <li className="text-muted-foreground">Signé le {formatDateTime(contract.signatures.client_at)} / {formatDateTime(contract.signatures.provider_at)}</li>
              <li className="text-muted-foreground">Réglé (déclaré) : {formatMoney(contract.paid.declared, contract.currency)} · confirmé : {formatMoney(contract.paid.confirmed, contract.currency)}</li>
            </ul>
          </Section>
          <Section title="Jalons et livraisons">
            <ol className="mt-3 space-y-3 text-sm">
              {contract.milestones.map((m) => (
                <li key={m.id} className="rounded-lg border border-border p-3">
                  <div className="flex flex-wrap items-center justify-between gap-2"><span className="font-semibold">{m.position}. {m.title}</span><Badge tone={MILESTONE_TONES[m.status]}>{m.status_label}</Badge></div>
                  <p className="mt-1 text-xs text-muted-foreground">{formatMoney(m.amount, contract.currency)}{m.due_on ? ` · échéance ${formatDate(m.due_on)}` : ''} · {m.payment.status_label}</p>
                  {m.deliverables.map((d) => (
                    <div key={d.id} className="mt-2 border-t border-border pt-2">
                      <p className="text-xs font-semibold">Livraison du {formatDateTime(d.submitted_at)} — {d.status === 'approved' ? 'validée' : d.status === 'revision_requested' ? 'corrections demandées' : 'à vérifier'}</p>
                      <p className="mt-1 whitespace-pre-line text-muted-foreground">{d.message}</p>
                      {d.files.map((f) => <a key={f.id} href={`/bff/admin/disputes/deliverable-files/${f.id}`} className="mt-1 flex items-center gap-1.5 font-semibold text-primary"><FileText size={13} />{f.name}</a>)}
                      {d.links.map((l) => <a key={l} href={l} target="_blank" rel="noopener noreferrer nofollow" className="mt-1 flex items-center gap-1.5 break-all font-semibold text-primary"><Link2 size={13} />{l}</a>)}
                      {d.review_note && <p className="mt-1 text-xs">Note du client : {d.review_note}</p>}
                    </div>
                  ))}
                </li>
              ))}
            </ol>
          </Section>
          {contract.check_ins.length > 0 && (
            <Section title="Pointages sur place">
              <ul className="mt-3 space-y-1 text-sm text-muted-foreground">{contract.check_ins.map((c) => <li key={c.checked_in_at}>{formatDateTime(c.checked_in_at)}{c.distance_m !== null ? ` · à ~${c.distance_m} m du lieu` : ''}</li>)}</ul>
            </Section>
          )}
          <Section title="Messages du contrat" description="Échanges entre les parties avant et pendant le litige (preuves).">
            <ul className="mt-3 max-h-96 space-y-2 overflow-y-auto text-sm">
              {data.contract_messages.map((m) => (
                <li key={m.id} className={m.system ? 'text-xs text-muted-foreground' : ''}>
                  <span className="text-xs text-muted-foreground">{formatDateTime(m.created_at)} · </span>{m.system ? m.body : <><span className="font-semibold">{m.author?.full_name} : </span>{m.body}</>}
                  {m.file && <a href={`/bff/admin/disputes/${dispute.id}/contract-messages/${m.id}/file`} className="ml-1 font-semibold text-primary">({m.file.name})</a>}
                </li>
              ))}
            </ul>
          </Section>
        </div>
      </div>
    </>
  )
}
