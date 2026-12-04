import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { BadgeCheck, CalendarClock, Globe, Languages, Mail, MapPin, Phone } from 'lucide-react'
import { Avatar } from '@/components/espace/avatar'
import { EducationItem, ExperienceItem } from '@/components/espace/career-items'
import { ReportProfile } from '@/components/common/report-profile'
import { serverData } from '@/lib/server/api'
import type { Education, Experience, Skill } from '@/lib/types/profile'

type PublicProfile = {
  edl_id: string
  full_name: string
  headline: string | null
  bio: string | null
  avatar_url: string | null
  trust_level: { level: number; label: string }
  availability_label: string | null
  languages: string[]
  website: string | null
  linkedin_url: string | null
  contact?: { email: string | null; phone: string | null }
  location?: { commune: string | null; quartier: string | null }
  skills?: Skill[]
  experiences?: Experience[]
  educations?: Education[]
}

type Props = { params: Promise<{ edlId: string }> }

const getProfile = async (id: string) => serverData<PublicProfile>(`/profiles/${encodeURIComponent(id)}`)

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const profile = await getProfile((await params).edlId)
  return profile ? { title: profile.full_name, description: profile.headline ?? undefined } : { title: 'Profil introuvable' }
}

const card = 'rounded-xl border border-border bg-card p-5 sm:p-6'

export default async function PublicProfilePage({ params }: Props) {
  const profile = await getProfile((await params).edlId)
  if (!profile) notFound()

  const place = [profile.location?.quartier, profile.location?.commune].filter(Boolean).join(', ')

  return (
    <div className="container-site py-12">
      <div className="grid gap-5 lg:grid-cols-[minmax(0,1.65fr)_minmax(280px,1fr)]">
        <div className="flex flex-col gap-5">
          <section className="overflow-hidden rounded-xl border border-border bg-card">
            <div className="h-24 bg-secondary" />
            <div className="px-6 pb-6">
              <div className="-mt-10 flex flex-wrap items-end gap-4">
                <Avatar name={profile.full_name} url={profile.avatar_url} />
                <div className="pb-1">
                  <h1 className="text-2xl font-bold">{profile.full_name}</h1>
                  {profile.headline && <p className="mt-1 text-sm text-muted-foreground">{profile.headline}</p>}
                </div>
              </div>
              <p className="mt-4 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                {place && <><MapPin size={16} />{place}<span className="mx-1">·</span></>}
                <BadgeCheck size={16} className="text-primary" />{profile.trust_level.label}
              </p>
              {profile.bio && <div className="mt-6 border-t border-border pt-5"><h2 className="font-bold">À propos</h2><p className="mt-2 whitespace-pre-line text-sm leading-7 text-muted-foreground">{profile.bio}</p></div>}
            </div>
          </section>
          {profile.experiences && profile.experiences.length > 0 && (
            <section className={card}><h2 className="text-lg font-bold">Expériences professionnelles</h2><div className="mt-5 flex flex-col gap-6">{profile.experiences.map((item) => <ExperienceItem key={item.id} experience={item} />)}</div></section>
          )}
          {profile.educations && profile.educations.length > 0 && (
            <section className={card}><h2 className="text-lg font-bold">Formation</h2><div className="mt-5 flex flex-col gap-6">{profile.educations.map((item) => <EducationItem key={item.id} education={item} />)}</div></section>
          )}
        </div>
        <div className="flex flex-col gap-5">
          <section className={card}>
            <h2 className="text-lg font-bold">En bref</h2>
            <div className="mt-5 flex flex-col gap-4 text-sm text-muted-foreground">
              {profile.availability_label && <p className="flex items-center gap-3"><CalendarClock size={16} />{profile.availability_label}</p>}
              {profile.languages.length > 0 && <p className="flex items-center gap-3"><Languages size={16} />{profile.languages.join(', ')}</p>}
              {profile.contact?.email && <a href={`mailto:${profile.contact.email}`} className="flex items-center gap-3 hover:text-primary"><Mail size={16} />{profile.contact.email}</a>}
              {profile.contact?.phone && <a href={`tel:${profile.contact.phone}`} className="flex items-center gap-3 hover:text-primary"><Phone size={16} />{profile.contact.phone}</a>}
              {profile.website && <a href={profile.website} target="_blank" rel="noopener noreferrer" className="flex items-center gap-3 break-all hover:text-primary"><Globe size={16} className="shrink-0" />{profile.website}</a>}
              {profile.linkedin_url && <a href={profile.linkedin_url} target="_blank" rel="noopener noreferrer" className="flex items-center gap-3 hover:text-primary"><Globe size={16} />LinkedIn</a>}
            </div>
          </section>
          {profile.skills && profile.skills.length > 0 && (
            <section className={card}>
              <h2 className="text-lg font-bold">Compétences</h2>
              <div className="mt-4 flex flex-wrap gap-2">{profile.skills.map((skill) => <span key={skill.id} className="rounded-lg bg-secondary px-3 py-2 text-xs font-semibold text-primary">{skill.name}{skill.level_label && <span className="font-normal text-muted-foreground"> · {skill.level_label}</span>}</span>)}</div>
            </section>
          )}
          <ReportProfile edlId={profile.edl_id} name={profile.full_name} />
        </div>
      </div>
    </div>
  )
}
