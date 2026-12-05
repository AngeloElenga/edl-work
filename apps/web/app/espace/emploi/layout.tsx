import { redirect } from 'next/navigation'
import { getCurrentUser } from '@/lib/server/session'

/** Recherche d'emploi : réservée aux comptes qui ne recrutent pas (Laravel applique la même règle). */
export default async function JobSeekerLayout({ children }: { children: React.ReactNode }) {
  const user = await getCurrentUser()
  if (!user?.capabilities.seek_jobs) redirect('/espace')
  return children
}
