import type { Metadata } from 'next'
import Link from 'next/link'
import { redirect } from 'next/navigation'
import { ClipboardList, Plus } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { primaryButton } from '@/components/espace/ui'
import { Badge } from '@/components/ui/badge'
import { formatRelative } from '@/lib/format'
import { budgetLabel, MISSION_TONES } from '@/lib/services'
import { serverApi } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { ManagedMission } from '@/lib/types/services'
import { cn } from '@/lib/utils'

export const metadata: Metadata = { title: 'Mes missions' }

const TABS = [{ value: 'active', label: 'En cours' }, { value: 'done', label: 'Terminées' }, { value: 'all', label: 'Toutes' }]

export default async function MyMissionsPage({ searchParams }: { searchParams: Promise<{ state?: string; page?: string }> }) {
  const [user, features, params] = await Promise.all([getCurrentUser(), getFeatures(), searchParams])
  if (!user?.capabilities.hire_services || !features.services) redirect('/espace')

  const state = TABS.some((tab) => tab.value === params.state) ? params.state! : 'active'
  const missions = await serverApi<Paginated<ManagedMission>>(`/me/missions?state=${state}&page=${Number(params.page) || 1}`)

  return (
    <>
      <PageHeader
        eyebrow="SERVICES"
        title="Mes missions"
        description="Vos besoins publiés, les devis reçus et les contrats en cours. Les missions de vos organisations apparaissent aussi."
        actions={<Link href="/espace/missions/nouvelle" className={primaryButton}><Plus size={16} />Publier une mission</Link>}
      />
      <nav className="mb-5 flex gap-2" aria-label="Filtrer">
        {TABS.map((tab) => <Link key={tab.value} href={`/espace/missions?state=${tab.value}`} aria-current={state === tab.value ? 'page' : undefined} className={cn('rounded-lg px-3 py-2 text-sm font-semibold', state === tab.value ? 'bg-primary text-primary-foreground' : 'border border-border bg-card hover:bg-muted')}>{tab.label}</Link>)}
      </nav>
      {!missions?.data.length ? (
        <EmptyState icon={ClipboardList} title="Aucune mission ici">
          Décrivez votre besoin (travaux, réparation, création, accompagnement…) et recevez des devis de prestataires de votre ville.
          <Link href="/espace/missions/nouvelle" className={`${primaryButton} mt-4`}>Publier une mission</Link>
        </EmptyState>
      ) : (
        <>
          <div className="divide-y divide-border rounded-xl border border-border bg-card">
            {missions.data.map((mission) => (
              <Link key={mission.id} href={`/espace/missions/${mission.id}`} className="flex flex-wrap items-center gap-4 p-5 hover:bg-muted/60">
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <Badge tone={MISSION_TONES[mission.status]}>{mission.status_label}</Badge>
                    {mission.organization && <span className="text-xs font-semibold text-muted-foreground">{mission.organization.name}</span>}
                    {mission.is_urgent && <Badge tone="danger">Urgent</Badge>}
                  </div>
                  <h2 className="mt-2 font-bold">{mission.title}</h2>
                  <p className="mt-1 text-sm text-muted-foreground">{mission.reference} · {budgetLabel(mission.budget)} · {mission.workplace === 'remote' ? 'À distance' : mission.location ?? 'Lieu à préciser'}{mission.published_at ? ` · publiée ${formatRelative(mission.published_at)}` : ''}</p>
                </div>
                <div className="flex flex-wrap items-center gap-2 text-sm">
                  {mission.contract ? <Badge tone="primary">Contrat : {mission.contract.status_label}</Badge> : (
                    <span className="font-semibold">{mission.quotes_count} devis{mission.shortlisted_count ? ` · ${mission.shortlisted_count} présélectionné(s)` : ''}</span>
                  )}
                </div>
              </Link>
            ))}
          </div>
          <div className="mt-6"><Pagination page={missions.meta.current_page} lastPage={missions.meta.last_page} href={(page) => `/espace/missions?state=${state}&page=${page}`} /></div>
        </>
      )}
    </>
  )
}
