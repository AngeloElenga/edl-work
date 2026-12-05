import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { CheckCircle2, CircleDashed } from 'lucide-react'
import { Avatar } from '@/components/espace/avatar'
import { BackLink, Section } from '@/components/espace/ui'
import { LearnerActions } from '@/components/trainings/manage/learner-actions'
import { RevokeCertificate } from '@/components/trainings/manage/revoke-certificate'
import { ProgressBar } from '@/components/trainings/progress-bar'
import { Badge } from '@/components/ui/badge'
import { formatDate, formatDateTime, formatMoney } from '@/lib/format'
import { roleAtLeast } from '@/lib/organizations'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import { getManagedCourse } from '@/lib/server/trainings'
import { ENROLLMENT_TONES, PAYMENT_TONES } from '@/lib/trainings'
import type { LearnerDetail } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Parcours de l’apprenant' }

export default async function LearnerPage({ params }: { params: Promise<{ id: string; courseId: string; enrollmentId: string }> }) {
  const { id, courseId, enrollmentId } = await params
  const [organization, course, detail] = await Promise.all([
    getManagedOrganization(id),
    getManagedCourse(courseId),
    serverData<LearnerDetail>(`/manage/enrollments/${encodeURIComponent(enrollmentId)}`),
  ])
  if (!detail) notFound()
  const manager = roleAtLeast(organization!.my_role, 'recruiter')
  const { enrollment, eligibility } = detail
  const lessonTitle = new Map(detail.lessons.map((lesson) => [lesson.id, lesson.title]))

  return (
    <div className="max-w-4xl">
      <BackLink href={`/espace/organisations/${id}/formations/${courseId}/inscrits`}>Inscrits</BackLink>
      <div className="mt-5 flex flex-wrap items-center gap-4">
        <Avatar name={enrollment.learner.full_name} url={enrollment.learner.avatar_url} className="size-14 rounded-full text-lg" />
        <div className="min-w-0 flex-1">
          <h3 className="text-xl font-bold"><Link href={`/profils/${enrollment.learner.edl_id}`} className="hover:text-primary">{enrollment.learner.full_name}</Link></h3>
          <p className="text-sm text-muted-foreground">{[enrollment.learner.edl_id, enrollment.learner.phone, enrollment.learner.email].filter(Boolean).join(' · ')}</p>
        </div>
        <div className="flex flex-wrap gap-2">
          {enrollment.payment_status !== 'free' && <Badge tone={PAYMENT_TONES[enrollment.payment_status]}>{enrollment.payment_label}{enrollment.amount !== null && enrollment.currency ? ` · ${formatMoney(enrollment.amount, enrollment.currency)}` : ''}</Badge>}
          <Badge tone={ENROLLMENT_TONES[enrollment.status]}>{enrollment.status_label}</Badge>
        </div>
      </div>
      <div className="mt-4"><LearnerActions learner={enrollment} manager={manager} certificateType={course!.certificate_type} /></div>

      <div className="mt-6 grid grid-cols-1 items-start gap-5 lg:grid-cols-[1.4fr_1fr]">
        <div className="space-y-5">
          {detail.lessons.length > 0 && (
            <Section title="Leçons" description={`${eligibility.lessons.done} sur ${eligibility.lessons.total} terminées`}>
              <div className="mt-3"><ProgressBar value={enrollment.progress_percent} /></div>
              <ul className="mt-4 divide-y divide-border">
                {detail.lessons.map((lesson) => (
                  <li key={lesson.id} className="flex items-center gap-3 py-2.5 text-sm">
                    {lesson.completed_at ? <CheckCircle2 size={17} className="shrink-0 text-emerald-600" /> : <CircleDashed size={17} className="shrink-0 text-muted-foreground" />}
                    <span className="min-w-0 flex-1 truncate">{lesson.title}{lesson.is_final_exam && ' (examen final)'}</span>
                    {lesson.type === 'quiz' && <span className="text-xs text-muted-foreground">{lesson.best_score !== null ? `${lesson.best_score} %` : '—'} · {lesson.attempts} tentative(s)</span>}
                  </li>
                ))}
              </ul>
            </Section>
          )}
          {detail.sessions.length > 0 && (
            <Section title="Présence" description={eligibility.attendance ? `${eligibility.attendance.attended} sur ${eligibility.attendance.total} séance(s) tenue(s) · ${eligibility.attendance.rate} % (minimum ${eligibility.attendance.required} %)` : undefined}>
              <ul className="mt-4 divide-y divide-border">
                {detail.sessions.map((session) => (
                  <li key={session.id} className="flex items-center gap-3 py-2.5 text-sm">
                    {session.present ? <CheckCircle2 size={17} className="shrink-0 text-emerald-600" /> : <CircleDashed size={17} className="shrink-0 text-muted-foreground" />}
                    <span className="flex-1">{session.title ?? formatDate(session.starts_at)}{session.title && ` · ${formatDate(session.starts_at)}`}</span>
                    {session.status === 'cancelled' ? <Badge tone="danger">Annulée</Badge> : session.present ? <span className="text-xs text-muted-foreground">{session.method === 'qr' ? 'QR' : 'Saisie'}</span> : null}
                  </li>
                ))}
              </ul>
            </Section>
          )}
        </div>
        <div className="space-y-5">
          <Section title="Attestation">
            {enrollment.certificate ? (
              <div className="mt-3 space-y-3 text-sm">
                <p>Code <Link href={`/attestations/${enrollment.certificate.code}`} className="font-mono font-semibold text-primary">{enrollment.certificate.code}</Link> · délivrée le {formatDate(enrollment.certificate.issued_at)}</p>
                {enrollment.certificate.valid ? (manager && <RevokeCertificate code={enrollment.certificate.code} />) : <Badge tone="danger">Révoquée</Badge>}
              </div>
            ) : (
              <div className="mt-3 text-sm">
                {eligibility.certificate_eligible ? <p className="text-emerald-700 dark:text-emerald-300">Conditions remplies.</p> : (
                  <ul className="space-y-1 text-muted-foreground">{eligibility.missing.map((line) => <li key={line}>• {line}</li>)}</ul>
                )}
              </div>
            )}
          </Section>
          {detail.last_attempts.length > 0 && (
            <Section title="Dernières tentatives">
              <ul className="mt-3 space-y-2 text-sm">
                {detail.last_attempts.map((attempt, index) => (
                  <li key={index} className="flex justify-between gap-2">
                    <span className="truncate">{lessonTitle.get(attempt.lesson_id) ?? 'Quiz'}</span>
                    <span className={attempt.passed ? 'text-emerald-700 dark:text-emerald-300' : 'text-destructive'}>{attempt.score} % · {formatDateTime(attempt.at)}</span>
                  </li>
                ))}
              </ul>
            </Section>
          )}
          {enrollment.payment_reference && <p className="px-1 text-xs text-muted-foreground">Référence du règlement : {enrollment.payment_reference}</p>}
        </div>
      </div>
    </div>
  )
}
