import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowRight, BadgeCheck, CalendarClock, Globe, Languages, Mail, MapPin, Phone } from 'lucide-react'
import { Avatar } from '@/components/espace/avatar'
import { EducationItem, ExperienceItem } from '@/components/espace/career-items'
import { PageHeader } from '@/components/espace/page-header'
import { Section, primaryButton } from '@/components/espace/ui'
import { serverData } from '@/lib/server/api'
import type { Profile } from '@/lib/types/profile'
import { placeLabel } from '@/lib/geo'

export const metadata: Metadata = { title: 'Mon profil' }

export default async function ProfilePage() {
  const profile = await serverData<Profile>('/me/profile')
  if (!profile) notFound()

  const place = placeLabel(profile.location)

  return (
    <>
      <PageHeader eyebrow="MON PARCOURS" title="Mon profil professionnel" description="Présentez votre parcours et mettez vos compétences en valeur."
        actions={<Link href="/espace/profil/modifier" className={primaryButton}>Modifier mon profil <ArrowRight size={16} /></Link>} />

      {profile.completion < 100 && (
        <div className="mb-5 rounded-xl border border-border bg-card p-5">
          <div className="flex items-center justify-between gap-3 text-sm">
            <p className="font-semibold">Profil complété à {profile.completion} %</p>
            <Link href="/espace/profil/modifier" className="font-semibold text-primary">Compléter</Link>
          </div>
          <div className="mt-3 h-2 overflow-hidden rounded-full bg-muted"><div className="h-full rounded-full bg-primary" style={{ width: `${profile.completion}%` }} /></div>
        </div>
      )}

      <div className="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(280px,1fr)]">
        <div className="flex flex-col gap-5">
          <section className="overflow-hidden rounded-xl border border-border bg-card">
            <div className="h-24 bg-secondary" />
            <div className="px-6 pb-6">
              <div className="-mt-10 flex flex-wrap items-end gap-4">
                <Avatar name={profile.full_name} url={profile.avatar_url} />
                <div className="pb-1">
                  <h2 className="text-2xl font-bold">{profile.full_name}</h2>
                  <p className="mt-1 text-sm text-muted-foreground">{profile.headline ?? 'Ajoutez un titre professionnel'}</p>
                </div>
              </div>
              <p className="mt-4 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                {place && <><MapPin size={16} />{place}<span className="mx-1">·</span></>}
                <span className="font-mono">{profile.edl_id}</span>
                <span className="mx-1">·</span>
                <BadgeCheck size={16} className="text-primary" />{profile.trust_level.label}
              </p>
              <div className="mt-6 border-t border-border pt-5">
                <h3 className="font-bold">À propos</h3>
                <p className="mt-2 max-w-2xl whitespace-pre-line text-sm leading-7 text-muted-foreground">{profile.bio ?? 'Présentez-vous en quelques lignes : votre métier, ce que vous savez faire, ce que vous recherchez.'}</p>
              </div>
            </div>
          </section>

          <Section title="Expériences professionnelles" href="/espace/parcours/experiences" link="Gérer">
            <div className="mt-5 flex flex-col gap-6">
              {profile.experiences.length ? profile.experiences.map((experience) => <ExperienceItem key={experience.id} experience={experience} />) : <p className="text-sm text-muted-foreground">Aucune expérience ajoutée.</p>}
            </div>
          </Section>
          <Section title="Études et diplômes" href="/espace/parcours/formation" link="Gérer">
            <div className="mt-5 flex flex-col gap-6">
              {profile.educations.length ? profile.educations.map((education) => <EducationItem key={education.id} education={education} />) : <p className="text-sm text-muted-foreground">Aucune formation ajoutée.</p>}
            </div>
          </Section>
        </div>

        <div className="flex flex-col gap-5">
          <Section title="Coordonnées" href="/espace/parametres" link="Modifier">
            <div className="mt-5 flex flex-col gap-4 text-sm text-muted-foreground">
              {profile.email && <p className="flex items-center gap-3"><Mail size={16} />{profile.email}{profile.email_verified && <BadgeCheck size={15} className="text-primary" aria-label="Vérifié" />}</p>}
              {profile.phone && <p className="flex items-center gap-3"><Phone size={16} />{profile.phone}{profile.phone_verified && <BadgeCheck size={15} className="text-primary" aria-label="Vérifié" />}</p>}
              {place && <p className="flex items-center gap-3"><MapPin size={16} />{place}</p>}
              {profile.availability_label && <p className="flex items-center gap-3"><CalendarClock size={16} />{profile.availability_label}</p>}
              {profile.languages.length > 0 && <p className="flex items-center gap-3"><Languages size={16} />{profile.languages.join(', ')}</p>}
              {profile.website && <a href={profile.website} target="_blank" rel="noopener noreferrer" className="flex items-center gap-3 break-all hover:text-primary"><Globe size={16} className="shrink-0" />{profile.website}</a>}
            </div>
          </Section>
          <Section title="Compétences" href="/espace/parcours/competences" link="Gérer">
            <div className="mt-4 flex flex-wrap gap-2">
              {profile.skills.length ? profile.skills.map((skill) => (
                <span key={skill.id} className="rounded-lg bg-secondary px-3 py-2 text-xs font-semibold text-primary">{skill.name}{skill.level_label && <span className="font-normal text-muted-foreground"> · {skill.level_label}</span>}</span>
              )) : <p className="text-sm text-muted-foreground">Aucune compétence ajoutée.</p>}
            </div>
          </Section>
          <Section title="Documents" href="/espace/parcours/documents" link="Gérer">
            <p className="mt-3 text-sm leading-6 text-muted-foreground">Vos CV sont privés : seuls les recruteurs des offres auxquelles vous postulez peuvent les ouvrir.</p>
          </Section>
          <Link href={`/profils/${profile.edl_id}`} className="text-sm font-semibold text-primary">Voir mon profil public →</Link>
        </div>
      </div>
    </>
  )
}
