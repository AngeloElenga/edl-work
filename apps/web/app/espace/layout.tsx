import { redirect } from 'next/navigation'
import { EspaceShell } from '@/components/espace/espace-shell'
import { buildEspaceNav } from '@/lib/espace-nav'
import { serverData } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { MyOrganization } from '@/lib/types/user'

/** Espace personnel unique : emploi, formations, services… dans un seul menu. */
export default async function EspaceLayout({ children }: { children: React.ReactNode }) {
  const user = await getCurrentUser()
  if (!user) redirect('/connexion?redirect=/espace')

  const [features, organizations] = await Promise.all([
    getFeatures(),
    serverData<MyOrganization[]>('/me/organizations').then((list) => list ?? []),
  ])

  return <EspaceShell sections={buildEspaceNav(user, features, organizations)}>{children}</EspaceShell>
}
