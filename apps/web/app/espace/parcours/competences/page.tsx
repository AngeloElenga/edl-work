import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowRight } from 'lucide-react'
import { PageHeader } from '@/components/espace/page-header'
import { SkillsEditor } from '@/components/espace/skills-editor'
import { linkButton } from '@/components/espace/ui'
import { serverData } from '@/lib/server/api'
import type { Profile } from '@/lib/types/profile'

export const metadata: Metadata = { title: 'Mes compétences' }

export default async function SkillsPage() {
  const profile = await serverData<Profile>('/me/profile')
  if (!profile) notFound()

  return (
    <>
      <PageHeader eyebrow="MON PARCOURS" title="Mes compétences" description="Faites découvrir ce que vous savez faire."
        actions={<Link href="/espace/profil" className={linkButton}>Voir mon profil <ArrowRight size={16} /></Link>} />
      <SkillsEditor skills={profile.skills} />
    </>
  )
}
