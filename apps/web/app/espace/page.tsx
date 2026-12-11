import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight, Bell, Bookmark, BriefcaseBusiness, Building2, CalendarDays, Clock3, FileText, PartyPopper, Presentation, Wrench } from 'lucide-react'
import { ApplicationStatusBadge } from '@/components/espace/application-status-badge'
import { JobCard } from '@/components/jobs/job-card'
import { Alert } from '@/components/ui/alert'
import { formatDateTime, formatMoney, formatRelative, initials } from '@/lib/format'
import { Badge } from '@/components/ui/badge'
import { serverApi, serverData } from '@/lib/server/api'
import { ProgressBar } from '@/components/trainings/progress-bar'
import type { Enrollment, ManagedCourse } from '@/lib/types/trainings'
import type { ContractCard } from '@/lib/types/services'
import { CONTRACT_TONES } from '@/lib/services'
import { roleAtLeast } from '@/lib/organizations'
import { redirect } from 'next/navigation'
import { OrganizationLogo } from '@/components/jobs/organization-logo'
import { isStaffAccount } from '@/lib/account'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { MyOrganization } from '@/lib/types/user'
import type { Paginated } from '@/lib/types/api'
import type { MyApplication } from '@/lib/types/applications'
import type { Job, Match } from '@/lib/types/jobs'
import { MatchBadge } from '@/components/jobs/match-card'

export const metadata: Metadata = { title: 'Mon espace' }

export default async function EspacePage({ searchParams }: { searchParams: Promise<{ bienvenue?: string }> }) {
  const [user, features, { bienvenue }] = await Promise.all([getCurrentUser(), getFeatures(), searchParams])
  if (!user) return null
  // L'équipe d'administration travaille dans /admin.
  if (isStaffAccount(user)) redirect('/admin')

  // Un compte qui recrute pour une organisation ne cherche pas d'emploi.
  const candidate = user.profiles.includes('candidate') && user.capabilities.seek_jobs && features.jobs === true
  const teacher = user.capabilities.teach && features.trainings === true
  const [applications, active, saved, unread, latest, organizations] = await Promise.all([
    candidate ? serverApi<Paginated<MyApplication>>('/me/applications') : null,
    candidate ? serverApi<Paginated<MyApplication>>('/me/applications?state=active') : null,
    candidate ? serverData<Job[]>('/me/saved-jobs') : null,
    serverData<{ unread: number }>('/me/notifications/unread-count'),
    candidate ? serverApi<Paginated<Job>>('/jobs?per_page=2', { auth: false, revalidate: 60 }) : null,
    serverData<MyOrganization[]>('/me/organizations'),
  ])
  const suggestions = candidate && features.ai_matching ? await serverData<{ job: Job; match: Match }[]>('/me/job-suggestions') : null
  const recruiter = user.capabilities.recruit || (organizations?.length ?? 0) > 0
  const [trainings, teaching, contracts] = await Promise.all([
    features.trainings ? serverApi<Paginated<Enrollment>>('/me/enrollments?state=active') : null,
    teacher ? serverApi<Paginated<ManagedCourse>>('/me/teaching') : null,
    features.services ? serverApi<Paginated<ContractCard>>('/me/contracts?state=active') : null,
  ])
  const hiring = (organizations ?? []).filter((organization) => organization.type !== 'training_organization' && roleAtLeast(organization.my_role, 'recruiter'))

  const all = applications?.data ?? []
  const stats = [
    { label: 'Candidatures envoyées', value: applications?.meta.total ?? 0, icon: FileText, href: '/espace/emploi/candidatures', note: 'Voir mes candidatures' },
    { label: 'En cours d’examen', value: active?.meta.total ?? 0, icon: Clock3, href: '/espace/emploi/candidatures?etat=en-cours', note: 'Suivre mes candidatures' },
    { label: 'Notifications non lues', value: unread?.unread ?? 0, icon: Bell, href: '/espace/notifications', note: 'Voir mes notifications' },
    { label: 'Emplois enregistrés', value: saved?.length ?? 0, icon: Bookmark, href: '/espace/emploi/sauvegardes', note: 'Voir mes favoris' },
  ]

  return (
    <>
      {bienvenue && (
        <Alert tone="success" className="mb-6"><PartyPopper className="mr-1 inline size-4" aria-hidden />Bienvenue, {user.first_name} ! Votre identifiant est <strong className="font-mono">{user.edl_id}</strong>.</Alert>
      )}
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p className="text-xs font-bold tracking-[.13em] text-primary">VOTRE ESPACE PERSONNEL</p>
          <h1 className="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Bonjour {user.first_name} <span className="text-primary">!</span></h1>
          <p className="mt-2 text-sm leading-6 text-muted-foreground">Voici ce qui se passe dans votre parcours professionnel.</p>
        </div>
        <div className="flex flex-wrap gap-2">
          {recruiter && features.jobs && (hiring.length > 0 || !organizations?.length) && <Link href={hiring.length ? `/espace/organisations/${hiring[0].id}/offres/nouvelle` : '/espace/organisations/nouvelle'} className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold hover:bg-muted"><Building2 size={16} /> {hiring.length ? 'Publier une offre' : 'Créer mon organisation'}</Link>}
          {teacher && <Link href="/espace/enseignement" className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold hover:bg-muted"><Presentation size={16} /> Mes formations animées</Link>}
          {features.services && <Link href="/espace/missions/nouvelle" className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold hover:bg-muted"><Wrench size={16} /> Confier une mission</Link>}
          {features.services && user.capabilities.provide && <Link href="/espace/prestations" className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold hover:bg-muted"><BriefcaseBusiness size={16} /> Missions pour moi</Link>}
          {candidate && <Link href="/emplois" className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground hover:opacity-90"><BriefcaseBusiness size={16} /> Explorer les emplois</Link>}
        </div>
      </div>

      {recruiter && (
        <section className="mt-7 rounded-xl border border-border bg-card p-5 sm:p-6">
          <div className="flex items-start justify-between gap-3">
            <div><h2 className="text-lg font-bold">Mes organisations</h2><p className="mt-1 text-sm text-muted-foreground">Offres, candidatures et entretiens de chacune.</p></div>
            <Link href="/espace/organisations/nouvelle" className="shrink-0 text-sm font-semibold text-primary">Ajouter</Link>
          </div>
          {organizations && organizations.length > 0 ? (
            <div className="mt-5 grid grid-cols-1 gap-3 md:grid-cols-2">
              {organizations.map((organization) => (
                <Link key={organization.id} href={`/espace/organisations/${organization.id}`} className="flex items-center gap-3 rounded-lg border border-border p-4 hover:bg-muted/60">
                  <OrganizationLogo name={organization.name} url={organization.logo_url} className="size-11" />
                  <span className="min-w-0 flex-1"><span className="block truncate text-sm font-bold">{organization.name}</span><span className="block text-xs text-muted-foreground">{organization.my_role_label}{organization.verified ? ' · vérifiée' : ''}</span></span>
                  <ArrowRight size={16} className="text-muted-foreground" />
                </Link>
              ))}
            </div>
          ) : (
            <p className="mt-4 text-sm text-muted-foreground">Créez votre organisation pour publier des offres, ou acceptez l’invitation d’une organisation. <Link href="/espace/organisations/nouvelle" className="font-semibold text-primary">Créer mon organisation</Link></p>
          )}
        </section>
      )}

      {features.services && (contracts?.data.length ?? 0) > 0 && (
        <section className="mt-7 rounded-xl border border-border bg-card p-5 sm:p-6">
          <div className="flex items-start justify-between gap-3">
            <div><h2 className="text-lg font-bold">Contrats en cours</h2><p className="mt-1 text-sm text-muted-foreground">Missions confiées et missions réalisées.</p></div>
            <Link href="/espace/contrats" className="shrink-0 text-sm font-semibold text-primary">Tout voir</Link>
          </div>
          <div className="mt-5 grid gap-3 md:grid-cols-2">
            {contracts!.data.slice(0, 4).map((contract) => (
              <Link key={contract.id} href={`/espace/contrats/${contract.id}`} className="rounded-lg border border-border p-4 hover:bg-muted/60">
                <span className="flex flex-wrap items-center gap-2"><Badge tone={CONTRACT_TONES[contract.status]}>{contract.status_label}</Badge><span className="text-xs text-muted-foreground">{contract.role === 'client' ? 'Client' : 'Prestataire'}</span></span>
                <span className="mt-2 block truncate text-sm font-bold">{contract.title}</span>
                <span className="mt-1 block text-xs text-muted-foreground">{formatMoney(contract.amount, contract.currency)} · {contract.progress.approved}/{contract.progress.total} jalon(s) validé(s)</span>
                {contract.status === 'pending_signature' && contract.role === 'provider' && <span className="mt-2 block text-xs font-semibold text-primary">À signer</span>}
                {contract.role === 'client' && contract.progress.awaiting_review > 0 && <span className="mt-2 block text-xs font-semibold text-primary">{contract.progress.awaiting_review} livraison(s) à vérifier</span>}
              </Link>
            ))}
          </div>
        </section>
      )}

      {teacher && (
        <section className="mt-7 rounded-xl border border-border bg-card p-5 sm:p-6">
          <div className="flex items-start justify-between gap-3">
            <div><h2 className="text-lg font-bold">Enseignement</h2><p className="mt-1 text-sm text-muted-foreground">Les formations que vous animez et vos prochaines séances.</p></div>
            <Link href="/espace/enseignement" className="shrink-0 text-sm font-semibold text-primary">Tout voir</Link>
          </div>
          {teaching?.data.length ? (
            <div className="mt-5 grid grid-cols-1 gap-3 md:grid-cols-2">
              {teaching.data.slice(0, 4).map((course) => (
                <Link key={course.id} href={`/espace/organisations/${course.organization.id}/formations/${course.id}`} className="rounded-lg border border-border p-4 hover:bg-muted/60">
                  <span className="block truncate text-sm font-bold">{course.title}</span>
                  <span className="mt-1 block truncate text-xs text-muted-foreground">{course.organization.name} · {course.status_label} · {course.enrollments_count ?? 0} inscrit(s)</span>
                  {course.next_session && <span className="mt-2 flex items-center gap-1.5 text-xs font-semibold text-primary"><CalendarDays size={13} />{formatDateTime(course.next_session.starts_at)}</span>}
                </Link>
              ))}
            </div>
          ) : (
            <p className="mt-4 text-sm text-muted-foreground">Aucune formation ne vous est encore confiée. <Link href="/espace/enseignement" className="font-semibold text-primary">Voir comment commencer</Link></p>
          )}
        </section>
      )}

      {trainings && trainings.data.length > 0 && (
        <section className="mt-7 rounded-xl border border-border bg-card p-5 sm:p-6">
          <div className="flex items-start justify-between gap-3">
            <div><h2 className="text-lg font-bold">Mes formations en cours</h2><p className="mt-1 text-sm text-muted-foreground">Reprenez là où vous vous êtes arrêté.</p></div>
            <Link href="/espace/formations" className="shrink-0 text-sm font-semibold text-primary">Tout voir</Link>
          </div>
          <div className="mt-5 grid grid-cols-1 gap-3 md:grid-cols-2">
            {trainings.data.slice(0, 4).map((enrollment) => (
              <Link key={enrollment.id} href={`/espace/formations/${enrollment.id}`} className="rounded-lg border border-border p-4 hover:bg-muted/60">
                <span className="block truncate text-sm font-bold">{enrollment.course.title}</span>
                <span className="mt-1 block truncate text-xs text-muted-foreground">{enrollment.course.organization.name} · {enrollment.status === 'pending_payment' ? 'En attente de paiement' : `${enrollment.progress_percent} %`}</span>
                {enrollment.status !== 'pending_payment' && <ProgressBar value={enrollment.progress_percent} className="mt-3" />}
              </Link>
            ))}
          </div>
        </section>
      )}

      {candidate && <>
      <div className="mt-7 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        {stats.map(({ label, value, icon: Icon, href, note }) => (
          <Link href={href} key={label} className="group rounded-xl border border-border bg-card p-5 transition-shadow hover:shadow-lg hover:shadow-primary/5">
            <div className="flex items-center justify-between">
              <span className="flex size-10 items-center justify-center rounded-lg bg-secondary text-primary"><Icon size={19} /></span>
              <ArrowRight size={16} className="text-muted-foreground group-hover:text-primary" />
            </div>
            <p className="mt-4 text-3xl font-bold tracking-tight">{String(value).padStart(2, '0')}</p>
            <p className="mt-1 text-sm font-semibold">{label}</p>
            <p className="mt-3 text-xs text-muted-foreground">{note}</p>
          </Link>
        ))}
      </div>

      <div className="mt-7 grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(290px,1fr)]">
        <section className="rounded-xl border border-border bg-card">
          <div className="flex items-start justify-between gap-4 border-b border-border p-5 sm:p-6">
            <div>
              <h2 className="text-lg font-bold">Mes candidatures récentes</h2>
              <p className="mt-1 text-sm text-muted-foreground">Suivez l’évolution de vos démarches.</p>
            </div>
            <Link href="/espace/emploi/candidatures" className="shrink-0 text-sm font-semibold text-primary">Tout voir <ArrowRight className="inline" size={15} /></Link>
          </div>
          {all.length > 0 ? (
            <div className="divide-y divide-border">
              {all.slice(0, 4).map((application) => (
                <Link href={`/espace/emploi/candidatures/${application.id}`} key={application.id} className="flex items-center gap-3 p-5 transition-colors hover:bg-muted/60 sm:px-6">
                  <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-secondary text-xs font-bold text-primary">{initials(application.job.organization)}</span>
                  <span className="min-w-0 flex-1">
                    <span className="block truncate text-sm font-bold">{application.job.title}</span>
                    <span className="mt-1 block truncate text-xs text-muted-foreground">{application.job.organization} · {formatRelative(application.applied_at)}</span>
                  </span>
                  <ApplicationStatusBadge status={application.status} label={application.status_label} />
                </Link>
              ))}
            </div>
          ) : (
            <div className="p-8 text-center">
              <p className="font-semibold">Aucune candidature pour l’instant.</p>
              <Link href="/emplois" className="mt-2 inline-block text-sm font-semibold text-primary">Trouver une offre →</Link>
            </div>
          )}
        </section>

        <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
          {suggestions ? (
            <>
              <h2 className="text-lg font-bold">Offres pour vous</h2>
              <p className="mt-1 text-sm text-muted-foreground">Selon vos compétences, votre expérience et votre position.</p>
              <div className="mt-5 flex flex-col gap-4">
                {suggestions.length ? suggestions.slice(0, 3).map(({ job, match }) => (
                  <div key={job.id} className="relative">
                    <JobCard job={job} />
                    <MatchBadge match={match} className="absolute bottom-6 right-16" />
                  </div>
                )) : <p className="text-sm text-muted-foreground">Complétez votre profil pour recevoir des suggestions.</p>}
              </div>
            </>
          ) : (
            <>
              <h2 className="text-lg font-bold">Offres récentes</h2>
              <p className="mt-1 text-sm text-muted-foreground">Les dernières opportunités publiées.</p>
              <div className="mt-5 flex flex-col gap-4">
                {latest?.data.length ? latest.data.map((job) => <JobCard key={job.id} job={job} />) : <p className="text-sm text-muted-foreground">Aucune offre pour le moment.</p>}
              </div>
            </>
          )}
        </section>
      </div>
      </>}

      {!candidate && !recruiter && !teacher && !trainings?.data.length && (
        <section className="mt-7 rounded-xl border border-border bg-card p-6">
          <h2 className="text-lg font-bold">Que voulez-vous faire ?</h2>
          <p className="mt-2 text-sm text-muted-foreground">Choisissez vos profils : « Candidat » pour postuler aux offres, « Recruteur » pour en publier, « Formateur » pour enseigner, « Apprenant » pour suivre des formations, « Prestataire » pour répondre aux missions.</p>
          <div className="mt-4 flex flex-wrap gap-4">
            <Link href="/espace/parametres#profils" className="inline-flex text-sm font-semibold text-primary">Choisir mes profils →</Link>
            {features.trainings && <Link href="/formations" className="inline-flex text-sm font-semibold text-primary">Parcourir les formations →</Link>}
          </div>
        </section>
      )}
    </>
  )
}
