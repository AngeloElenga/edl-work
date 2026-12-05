'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { Avatar } from '@/components/espace/avatar'
import { MatchBadge } from '@/components/jobs/match-card'
import { Alert } from '@/components/ui/alert'
import { api, type ApiError } from '@/lib/api/client'
import { formatRelative } from '@/lib/format'
import { PIPELINE } from '@/lib/jobs'
import type { ReviewedApplication } from '@/lib/types/recruitment'
import { placeLabel } from '@/lib/geo'

/**
 * Tableau des candidatures par étape (Kanban). Une carte change d'étape avec son menu :
 * le glisser-déposer n'est pas fiable sur téléphone.
 */
export function CandidateBoard({ organizationId, applications }: { organizationId: string; applications: ReviewedApplication[] }) {
  const router = useRouter()
  const [items, setItems] = React.useState(applications)
  const [error, setError] = React.useState<ApiError | null>(null)
  React.useEffect(() => setItems(applications), [applications])

  const move = async (application: ReviewedApplication, status: string) => {
    const previous = items
    setError(null)
    setItems(items.map((item) => (item.id === application.id ? { ...item, status: status as ReviewedApplication['status'] } : item)))
    try {
      await api.put(`/manage/applications/${application.id}/status`, { status })
      router.refresh()
    } catch (caught) {
      setItems(previous)
      setError(caught as ApiError)
    }
  }

  const columns = [...PIPELINE.map((step) => ({ value: step.value as string, label: step.label })), { value: 'withdrawn', label: 'Retirées' }]
    .map((column) => ({ ...column, items: items.filter((item) => item.status === column.value) }))
    .filter((column) => column.items.length > 0 || !['rejected', 'closed', 'withdrawn'].includes(column.value))

  return (
    <>
      {error && <Alert tone="error" className="mb-4">{error.message}</Alert>}
      <div className="-mx-5 flex gap-3 overflow-x-auto px-5 pb-3 sm:-mx-8 sm:px-8">
        {columns.map((column) => (
          <section key={column.value} aria-label={column.label} className="flex w-72 shrink-0 flex-col rounded-xl bg-muted/70 p-3">
            <h3 className="flex items-center justify-between px-1 text-sm font-bold">{column.label}<span className="rounded-full bg-card px-2 py-0.5 text-xs text-muted-foreground">{column.items.length}</span></h3>
            <div className="mt-3 flex flex-col gap-2">
              {column.items.map((application) => (
                <article key={application.id} className="rounded-lg border border-border bg-card p-3 shadow-xs">
                  <Link href={`/espace/organisations/${organizationId}/candidatures/${application.id}`} className="flex items-center gap-2.5">
                    <Avatar name={application.candidate.full_name} url={application.candidate.avatar_url} className="size-9 rounded-full border-0 text-xs" />
                    <span className="min-w-0">
                      <span className="block truncate text-sm font-bold hover:text-primary">{application.candidate.full_name}</span>
                      <span className="block truncate text-xs text-muted-foreground">{application.candidate.headline ?? (placeLabel(application.candidate) || 'Candidat')}</span>
                    </span>
                  </Link>
                  <div className="mt-2 flex items-center justify-between gap-2">
                    <p className="text-xs text-muted-foreground">Reçue {formatRelative(application.applied_at)}{application.has_resume && ' · CV joint'}</p>
                    {application.match && <MatchBadge match={application.match} />}
                  </div>
                  {application.status !== 'withdrawn' && (
                    <select value={application.status} onChange={(e) => move(application, e.target.value)} aria-label={`Étape de ${application.candidate.full_name}`} className="mt-2 h-8 w-full rounded-md border border-border bg-background px-2 text-xs">
                      {PIPELINE.map((step) => <option key={step.value} value={step.value}>{step.label}</option>)}
                    </select>
                  )}
                </article>
              ))}
              {column.items.length === 0 && <p className="px-1 py-4 text-center text-xs text-muted-foreground">Aucune</p>}
            </div>
          </section>
        ))}
      </div>
    </>
  )
}
