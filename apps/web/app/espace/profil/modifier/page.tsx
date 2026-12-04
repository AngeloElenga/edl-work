import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { AvatarEditor } from '@/components/espace/avatar-editor'
import { PageHeader } from '@/components/espace/page-header'
import { ProfileForm } from '@/components/espace/profile-form'
import { BackLink } from '@/components/espace/ui'
import { serverData } from '@/lib/server/api'
import type { Commune } from '@/lib/types/jobs'
import type { Profile } from '@/lib/types/profile'

export const metadata: Metadata = { title: 'Modifier mon profil' }

export default async function EditProfilePage() {
  const [profile, communes] = await Promise.all([
    serverData<Profile>('/me/profile'),
    serverData<Commune[]>('/geo/communes', { auth: false, revalidate: 86400 }),
  ])
  if (!profile) notFound()

  return (
    <div className="max-w-3xl">
      <BackLink href="/espace/profil">Retour au profil</BackLink>
      <div className="mt-6"><PageHeader eyebrow="MON PROFIL" title="Modifier mon profil" description="Ces informations sont présentées aux recruteurs selon vos choix de visibilité." /></div>
      <section className="mb-5 rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="mb-4 text-lg font-bold">Photo de profil</h2>
        <AvatarEditor name={profile.full_name} url={profile.avatar_url} />
      </section>
      <ProfileForm profile={profile} communes={communes ?? []} />
    </div>
  )
}
