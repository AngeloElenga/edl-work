import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowLeft, BadgeCheck, BriefcaseBusiness, CalendarDays, GraduationCap, MapPin, Users, Wallet } from 'lucide-react'
import { JobModeration } from '@/components/admin/job-moderation'
import { JobActions } from '@/components/jobs/job-actions'
import { MatchCard } from '@/components/jobs/match-card'
import { formatDate, formatRelative, formatSalary } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import type { Job } from '@/lib/types/jobs'
import { placeLabel } from '@/lib/geo'

type Props = { params: Promise<{ slug: string }> }

const getJob = (slug: string) => serverData<Job>(`/jobs/${encodeURIComponent(slug)}`)

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const job = await getJob((await params).slug)
  return job ? { title: `${job.title} — ${job.organization.name}`, description: job.description.slice(0, 160) } : { title: 'Offre introuvable' }
}

function Block({ title, text }: { title: string; text: string | null }) {
  if (!text) return null
  return (
    <div className="mt-8 border-t border-border pt-7">
      <h2 className="text-xl font-bold">{title}</h2>
      <p className="mt-3 whitespace-pre-line leading-7 text-muted-foreground">{text}</p>
    </div>
  )
}

export default async function JobPage({ params }: Props) {
  const job = await getJob((await params).slug)
  if (!job) notFound()

  const salary = formatSalary(job.salary)
  const place = placeLabel(job.location, { address: true }) || (job.workplace_type === 'remote' ? 'Télétravail' : 'Lieu non précisé')

  return (
    <div className="container-site py-12">
      <Link href="/emplois" className="inline-flex items-center gap-2 text-sm font-semibold text-primary"><ArrowLeft size={16} /> Retour aux emplois</Link>
      <div className="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-[2fr_1fr]">
        <article className="rounded-xl border border-border bg-card p-7">
          <div className="flex flex-wrap gap-2">
            <span className="rounded-md bg-secondary px-3 py-1 text-xs font-semibold text-primary">{job.contract_type_label}</span>
            <span className="rounded-md bg-muted px-3 py-1 text-xs font-semibold text-muted-foreground">{job.workplace_type_label}</span>
            {job.category && <span className="rounded-md bg-muted px-3 py-1 text-xs font-semibold text-muted-foreground">{job.category.name}</span>}
          </div>
          <h1 className="mt-5 text-3xl font-bold">{job.title}</h1>
          <p className="mt-2 text-muted-foreground">
            <Link href={`/entreprises/${job.organization.slug}`} className="inline-flex items-center gap-1 hover:text-primary">
              {job.organization.name}{job.organization.verified && <BadgeCheck size={16} className="text-primary" aria-label="Organisation vérifiée" />}
            </Link>
            {' · '}{place}
          </p>
          {job.published_at && <p className="mt-1 text-sm text-muted-foreground">Publiée {formatRelative(job.published_at)}</p>}

          <Block title="À propos de cette opportunité" text={job.description} />
          <Block title="Missions" text={job.missions} />
          <Block title="Profil recherché" text={job.requirements} />

          {job.skills.length > 0 && (
            <div className="mt-8 border-t border-border pt-7">
              <h2 className="text-xl font-bold">Compétences</h2>
              <div className="mt-4 flex flex-wrap gap-2">
                {job.skills.map((skill) => (
                  <span key={skill.name} className={`rounded-md px-2.5 py-1.5 text-xs font-medium ${skill.required ? 'bg-secondary text-primary' : 'bg-muted text-muted-foreground'}`}>{skill.name}{skill.required && ' · requise'}</span>
                ))}
              </div>
            </div>
          )}

          <Block title="Conditions particulières" text={job.special_conditions} />
        </article>

        <div className="flex flex-col gap-5 lg:sticky lg:top-6">
        <aside className="h-fit rounded-xl border border-border bg-card p-7">
          <h2 className="font-bold">En bref</h2>
          <div className="mt-5 flex flex-col gap-4 text-sm text-muted-foreground">
            <span className="flex gap-2"><MapPin size={17} className="shrink-0" />{place}</span>
            <span className="flex gap-2"><BriefcaseBusiness size={17} className="shrink-0" />{job.contract_type_label} · {job.work_schedule_label}</span>
            <span className="flex gap-2"><Wallet size={17} className="shrink-0" />{salary ?? 'Salaire non communiqué'}</span>
            {job.education_level_label && <span className="flex gap-2"><GraduationCap size={17} className="shrink-0" />{job.education_level_label}{job.experience_min_years ? ` · ${job.experience_min_years} an${job.experience_min_years > 1 ? 's' : ''} d’expérience` : ''}</span>}
            {job.positions_count > 1 && <span className="flex gap-2"><Users size={17} className="shrink-0" />{job.positions_count} postes</span>}
            {job.application_deadline && <span className="flex gap-2"><CalendarDays size={17} className="shrink-0" />Jusqu’au {formatDate(job.application_deadline)}</span>}
          </div>
          <div className="mt-6"><JobActions job={job} /></div>
          <JobModeration jobId={job.id} />
          <p className="mt-5 text-xs leading-5 text-muted-foreground">Un recruteur ne doit jamais vous demander d’argent pour postuler ou passer un entretien. Si c’est le cas, signalez l’offre.</p>
        </aside>
        {job.match && <MatchCard match={job.match} title="Votre correspondance" note="Complétez votre profil (compétences, expériences, position) pour un calcul plus juste. Le recruteur décide toujours." />}
        </div>
      </div>
    </div>
  )
}
