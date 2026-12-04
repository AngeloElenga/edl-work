import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight } from 'lucide-react'
import { CareerManager } from '@/components/espace/career-manager'
import { PageHeader } from '@/components/espace/page-header'
import { linkButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import type { Education } from '@/lib/types/profile'

export const metadata: Metadata = { title: 'Ma formation' }

export default async function EducationPage() {
  const items = await serverData<Education[]>('/me/educations')

  return (
    <>
      <PageHeader eyebrow="MON PARCOURS" title="Ma formation" description="Présentez vos études et vos acquis."
        actions={<Link href="/espace/profil" className={linkButton}>Voir mon profil <ArrowRight size={16} /></Link>} />
      {items ? <CareerManager kind="educations" items={items} /> : <Alert tone="error">Votre formation ne peut pas être chargée pour le moment.</Alert>}
    </>
  )
}
