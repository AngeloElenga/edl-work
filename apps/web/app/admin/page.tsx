import type { Metadata } from 'next'
import Link from 'next/link'
import { BadgeCheck, BriefcaseBusiness, CalendarDays, FileText, Flag, UsersRound, GraduationCap } from 'lucide-react'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { formatDateTime } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import type { AdminOverview } from '@/lib/types/admin'

export const metadata: Metadata = { title: 'Tableau de bord' }

export default async function AdminDashboardPage() {
  const data = await serverData<AdminOverview>('/admin/overview')
  if (!data) return <Alert tone="error">Les indicateurs ne peuvent pas être chargés pour le moment.</Alert>

  const blocks = [
    { title: 'Utilisateurs', icon: UsersRound, href: '/admin/utilisateurs', main: data.users.total, lines: [`${data.users.new_this_week} nouveaux cette semaine`, `${data.users.active_30_days} actifs sur 30 jours`, `${data.users.verified_contact} coordonnées vérifiées`, `${data.users.suspended} suspendus`] },
    { title: 'Organisations', icon: BadgeCheck, href: '/admin/verifications', main: data.organizations.total, lines: [`${data.organizations.verified} vérifiées`, `${data.organizations.pending_verification} vérifications en attente`] },
    { title: 'Offres publiées', icon: BriefcaseBusiness, href: '/emplois', main: data.jobs.published, lines: [`${data.jobs.published_this_week} publiées cette semaine`, `${data.jobs.suspended} suspendues`] },
    { title: 'Candidatures', icon: FileText, main: data.applications.total, lines: [`${data.applications.this_week} cette semaine`, `${data.applications.hired} recrutements`, `Taux d’aboutissement : ${data.applications.success_rate} %`] },
    { title: 'Entretiens', icon: CalendarDays, main: data.interviews.upcoming, lines: ['à venir', `${data.interviews.completed} effectués`, `${data.interviews.no_show} absences`] },
    { title: 'Formations publiées', icon: GraduationCap, href: '/admin/formations', main: data.trainings.published, lines: [`${data.trainings.enrollments} inscriptions (${data.trainings.enrollments_this_week} cette semaine)`, `${data.trainings.completed} formations terminées`, `${data.trainings.certificates} attestations valides`, `${data.trainings.suspended} suspendues`] },
    { title: 'Signalements ouverts', icon: Flag, href: '/admin/signalements', main: data.moderation.open_reports, lines: ['à traiter'] },
  ]

  return (
    <>
      <PageHeader eyebrow="ADMINISTRATION" title="Tableau de bord" description={`Indicateurs de la plateforme · ${formatDateTime(data.generated_at)}`} />
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        {blocks.map(({ title, icon: Icon, href, main, lines }) => {
          const content = (
            <>
              <span className="flex size-10 items-center justify-center rounded-lg bg-secondary text-primary"><Icon size={19} /></span>
              <p className="mt-4 text-3xl font-bold tracking-tight">{main}</p>
              <p className="mt-1 text-sm font-semibold">{title}</p>
              <ul className="mt-3 space-y-1 text-xs text-muted-foreground">{lines.map((line) => <li key={line}>{line}</li>)}</ul>
            </>
          )
          return href
            ? <Link key={title} href={href} className="rounded-xl border border-border bg-card p-5 transition-shadow hover:shadow-lg hover:shadow-primary/5">{content}</Link>
            : <div key={title} className="rounded-xl border border-border bg-card p-5">{content}</div>
        })}
      </div>
    </>
  )
}
