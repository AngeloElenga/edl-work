import type { Metadata } from 'next'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { formatDateTime } from '@/lib/format'
import { serverApi } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import type { AuditEntry } from '@/lib/types/admin'

export const metadata: Metadata = { title: 'Journal d’audit' }

const short = (values: Record<string, unknown> | null) => (values ? Object.entries(values).map(([key, value]) => `${key} : ${Array.isArray(value) ? value.join(', ') : String(value)}`).join(' · ') : '')

export default async function AuditPage({ searchParams }: { searchParams: Promise<Record<string, string | undefined>> }) {
  const raw = await searchParams
  const params = new URLSearchParams()
  for (const key of ['action', 'actor', 'from', 'to', 'page']) if (raw[key]) params.set(key, raw[key]!)
  const results = await serverApi<Paginated<AuditEntry>>(`/admin/audit-logs?${params}`)
  const pageHref = (page: number) => { const next = new URLSearchParams(params); next.set('page', String(page)); return `/admin/journal?${next}` }

  return (
    <>
      <PageHeader eyebrow="PLATEFORME" title="Journal d’audit" description="Toutes les actions sensibles, avec leur auteur et leur motif. Les entrées ne peuvent être ni modifiées ni supprimées." />
      <form className="mb-5 grid grid-cols-1 gap-2 rounded-xl border border-border bg-card p-3 md:grid-cols-[1fr_200px_160px_160px_auto]">
        <Input name="action" defaultValue={raw.action} placeholder="Action (ex. user., organization.)" aria-label="Action" />
        <Input name="actor" defaultValue={raw.actor} placeholder="Auteur (EDL-ID)" aria-label="Auteur" className="font-mono" />
        <Input name="from" type="date" defaultValue={raw.from} aria-label="Du" />
        <Input name="to" type="date" defaultValue={raw.to} aria-label="Au" />
        <Button type="submit" size="xl">Filtrer</Button>
      </form>
      {!results && <Alert tone="error">Le journal ne peut pas être chargé.</Alert>}
      {results && (
        <section className="overflow-hidden rounded-xl border border-border bg-card">
          {results.data.length === 0 && <p className="p-8 text-center text-sm text-muted-foreground">Aucune entrée.</p>}
          <ul className="divide-y divide-border text-sm">
            {results.data.map((entry) => (
              <li key={entry.id} className="px-5 py-3">
                <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                  <span className="font-mono text-xs font-semibold text-primary">{entry.action}</span>
                  <span className="text-xs text-muted-foreground">{formatDateTime(entry.at)}</span>
                  <span className="text-xs text-muted-foreground">{entry.actor ? `${entry.actor.full_name} (${entry.actor.edl_id})` : 'Système'}</span>
                  {entry.subject_type && <span className="text-xs text-muted-foreground">· {entry.subject_type} #{entry.subject_id}</span>}
                </div>
                {entry.reason && <p className="mt-1">{entry.reason}</p>}
                {(entry.old_values || entry.new_values) && <p className="mt-1 text-xs text-muted-foreground">{short(entry.old_values)}{entry.old_values && entry.new_values && ' → '}{short(entry.new_values)}</p>}
              </li>
            ))}
          </ul>
          {results.meta.last_page > 1 && <div className="border-t border-border p-4"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={pageHref} /></div>}
        </section>
      )}
    </>
  )
}
