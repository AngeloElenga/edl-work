import type { Metadata } from 'next'
import Link from 'next/link'
import { Bell } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { NotificationList } from '@/components/espace/notification-list'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { serverApi } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import type { AppNotification } from '@/lib/types/notifications'
import { cn } from '@/lib/utils'

export const metadata: Metadata = { title: 'Notifications' }

export default async function NotificationsPage({ searchParams }: { searchParams: Promise<{ page?: string; filtre?: string }> }) {
  const { page, filtre } = await searchParams
  const unreadOnly = filtre === 'non-lues'
  const results = await serverApi<Paginated<AppNotification>>(`/me/notifications?page=${Number(page) || 1}${unreadOnly ? '&unread=1' : ''}`)
  const unread = results?.meta.unread ?? 0

  const tab = (active: boolean) => cn('rounded-lg px-3 py-1.5 text-sm font-medium', active ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground')

  return (
    <>
      <PageHeader title="Notifications" description="Réponses des recruteurs, entretiens, invitations : tout arrive ici." />
      <nav aria-label="Filtrer" className="mb-4 inline-flex rounded-xl bg-muted p-1">
        <Link href="/espace/notifications" className={tab(!unreadOnly)} aria-current={!unreadOnly ? 'page' : undefined}>Toutes</Link>
        <Link href="/espace/notifications?filtre=non-lues" className={tab(unreadOnly)} aria-current={unreadOnly ? 'page' : undefined}>Non lues ({unread})</Link>
      </nav>

      {!results && <Alert tone="error">Vos notifications ne peuvent pas être chargées pour le moment.</Alert>}
      {results && results.data.length === 0 && <EmptyState icon={Bell} title={unreadOnly ? 'Tout est lu' : 'Aucune notification'}>Vous serez prévenu ici des réponses des recruteurs, des entretiens et des invitations.</EmptyState>}
      {results && results.data.length > 0 && <NotificationList notifications={results.data} unread={unread} />}
      {results && (
        <div className="mt-4">
          <Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => `/espace/notifications?page=${p}${unreadOnly ? '&filtre=non-lues' : ''}`} />
        </div>
      )}
    </>
  )
}
