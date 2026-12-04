import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight } from 'lucide-react'
import { CareerManager } from '@/components/espace/career-manager'
import { PageHeader } from '@/components/espace/page-header'
import { linkButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import type { Commune } from '@/lib/types/jobs'
import type { Experience } from '@/lib/types/profile'

export const metadata: Metadata = { title: 'Mes expériences' }

export default async function ExperiencesPage() {
  const [items, communes] = await Promise.all([
    serverData<Experience[]>('/me/experiences'),
    serverData<Commune[]>('/geo/communes', { auth: false, revalidate: 86400 }),
  ])

  return (
    <>
      <PageHeader eyebrow="MON PARCOURS" title="Mes expériences" description="Mettez en avant les étapes de votre parcours professionnel."
        actions={<Link href="/espace/profil" className={linkButton}>Voir mon profil <ArrowRight size={16} /></Link>} />
      {items ? <CareerManager kind="experiences" items={items} communes={communes ?? []} /> : <Alert tone="error">Vos expériences ne peuvent pas être chargées pour le moment.</Alert>}
    </>
  )
}
