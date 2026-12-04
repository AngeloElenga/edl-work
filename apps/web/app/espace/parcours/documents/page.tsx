import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight } from 'lucide-react'
import { PageHeader } from '@/components/espace/page-header'
import { ResumeManager } from '@/components/espace/resume-manager'
import { linkButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import type { Resume } from '@/lib/types/applications'

export const metadata: Metadata = { title: 'Mes documents' }

export default async function DocumentsPage() {
  const resumes = await serverData<Resume[]>('/me/resumes')

  return (
    <>
      <PageHeader eyebrow="MON PARCOURS" title="Mes documents" description="Retrouvez vos documents et votre CV professionnel."
        actions={<Link href="/espace/profil" className={linkButton}>Voir mon profil <ArrowRight size={16} /></Link>} />
      {resumes ? <ResumeManager resumes={resumes} /> : <Alert tone="error">Vos documents ne peuvent pas être chargés pour le moment.</Alert>}
    </>
  )
}
