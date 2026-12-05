import type { Metadata } from 'next'
import Link from 'next/link'
import { ChevronRight } from 'lucide-react'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Input, Select } from '@/components/ui/input'
import { ROLE_LABELS } from '@/lib/admin'
import { formatDate } from '@/lib/format'
import { serverApi } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import type { AdminUser } from '@/lib/types/admin'

export const metadata: Metadata = { title: 'Utilisateurs' }

export default async function AdminUsersPage({ searchParams }: { searchParams: Promise<{ q?: string; status?: string; role?: string; page?: string }> }) {
  const raw = await searchParams
  const params = new URLSearchParams()
  for (const key of ['q', 'status', 'role', 'page'] as const) if (raw[key]) params.set(key, raw[key]!)
  const results = await serverApi<Paginated<AdminUser>>(`/admin/users?${params}`)
  const pageHref = (page: number) => { const next = new URLSearchParams(params); next.set('page', String(page)); return `/admin/utilisateurs?${next}` }

  return (
    <>
      <PageHeader eyebrow="ADMINISTRATION" title="Utilisateurs" description={results ? `${results.meta.total} compte${results.meta.total > 1 ? 's' : ''}` : undefined} />
      <form className="mb-5 grid grid-cols-1 gap-2 rounded-xl border border-border bg-card p-3 md:grid-cols-[1fr_200px_220px_auto]">
        <Input name="q" defaultValue={raw.q} placeholder="Nom, e-mail, téléphone ou EDL-ID" aria-label="Rechercher" />
        <Select name="status" defaultValue={raw.status ?? ''} aria-label="Statut"><option value="">Tous les statuts</option><option value="active">Actifs</option><option value="suspended">Suspendus</option><option value="closed">Fermés</option></Select>
        <Select name="role" defaultValue={raw.role ?? ''} aria-label="Rôle"><option value="">Tous les rôles</option>{Object.entries(ROLE_LABELS).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</Select>
        <Button type="submit" size="xl">Rechercher</Button>
      </form>
      {!results && <Alert tone="error">La liste ne peut pas être chargée (permission ou connexion).</Alert>}
      {results && (
        <section className="overflow-hidden rounded-xl border border-border bg-card">
          {results.data.length === 0 && <p className="p-8 text-center text-sm text-muted-foreground">Aucun compte ne correspond.</p>}
          <div className="divide-y divide-border">
            {results.data.map((user) => (
              <Link key={user.id} href={`/admin/utilisateurs/${user.id}`} className="flex flex-wrap items-center gap-4 p-4 hover:bg-muted/60 sm:px-6">
                <div className="min-w-0 flex-1">
                  <p className="text-sm font-bold">{user.full_name} <span className="font-mono text-xs font-normal text-muted-foreground">{user.edl_id}</span></p>
                  <p className="mt-1 text-xs text-muted-foreground">{[user.phone, user.email].filter(Boolean).join(' · ')} · inscrit le {formatDate(user.created_at)}</p>
                  <p className="mt-1 text-xs text-muted-foreground">{user.roles.map((role) => ROLE_LABELS[role] ?? role).join(', ')}</p>
                </div>
                <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${user.status === 'active' ? 'bg-secondary text-primary' : 'bg-destructive/10 text-destructive'}`}>{user.status_label}</span>
                <ChevronRight size={17} className="text-muted-foreground" />
              </Link>
            ))}
          </div>
          {results.meta.last_page > 1 && <div className="border-t border-border p-4"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={pageHref} /></div>}
        </section>
      )}
    </>
  )
}
