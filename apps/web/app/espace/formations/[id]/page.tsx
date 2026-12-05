import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { Award, CheckCircle2, CircleDashed, ExternalLink, Video } from 'lucide-react'
import { PageHeader } from '@/components/espace/page-header'
import { BackLink, Section, linkButton, primaryButton } from '@/components/espace/ui'
import { CancelEnrollment, ReviewForm, SessionQrButton } from '@/components/trainings/learner-actions'
import { ProgressBar } from '@/components/trainings/progress-bar'
import { SessionList, sessionWhen } from '@/components/trainings/session-list'
import { Syllabus } from '@/components/trainings/syllabus'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDate } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import { getFeatures } from '@/lib/server/session'
import { ENROLLMENT_TONES } from '@/lib/trainings'
import type { EnrollmentDetail } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Ma formation' }

function Condition({ ok, label }: { ok: boolean; label: string }) {
  return (
    <li className="flex items-start gap-2 text-sm">
      {ok ? <CheckCircle2 size={17} className="mt-0.5 shrink-0 text-emerald-600" /> : <CircleDashed size={17} className="mt-0.5 shrink-0 text-muted-foreground" />}
      <span>{label}</span>
    </li>
  )
}

export default async function EnrollmentPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params
  const [detail, features] = await Promise.all([serverData<EnrollmentDetail>(`/me/enrollments/${encodeURIComponent(id)}`), getFeatures()])
  if (!detail) notFound()

  const { enrollment, eligibility } = detail
  const course = enrollment.course
  const access = enrollment.status === 'active' || enrollment.status === 'completed'
  const next = detail.lessons.find((lesson) => !lesson.completed && !lesson.locked)
  const now = Date.now()

  return (
    <div className="max-w-5xl">
      <BackLink href="/espace/formations">Mes formations</BackLink>
      <div className="mt-6">
        <PageHeader
          eyebrow={`${course.organization.name.toUpperCase()} · ${course.format_label.toUpperCase()}`}
          title={course.title}
          description={<span className="flex flex-wrap items-center gap-2"><Badge tone={ENROLLMENT_TONES[enrollment.status]}>{enrollment.status_label}</Badge>{enrollment.due_at && <span>À terminer avant le {formatDate(enrollment.due_at)}</span>}</span>}
          actions={<Link href={`/formations/${course.slug}`} className={linkButton}>Fiche de la formation</Link>}
        />
      </div>

      {detail.payment_instructions && <Alert tone="info" className="mb-5">{detail.payment_instructions}</Alert>}
      {enrollment.status === 'cancelled' && <Alert tone="error" className="mb-5">Inscription annulée{enrollment.cancel_reason ? ` : ${enrollment.cancel_reason}` : '.'} {enrollment.payment_status === 'refund_due' && 'Un remboursement est à effectuer par l’organisme.'}{enrollment.payment_status === 'refunded' && 'L’organisme indique vous avoir remboursé.'}</Alert>}

      <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-[1.6fr_1fr]">
        <div className="space-y-5">
          {detail.lessons.length > 0 && (
            <Section title="Programme" description={`${eligibility.lessons.done} leçon${eligibility.lessons.done > 1 ? 's' : ''} terminée${eligibility.lessons.done > 1 ? 's' : ''} sur ${eligibility.lessons.total}`}
              action={next && access ? <Link href={`/espace/formations/${enrollment.id}/lecons/${next.id}`} className={primaryButton}>{eligibility.lessons.done ? 'Continuer' : 'Commencer'}</Link> : undefined}>
              <div className="mt-4 flex items-center gap-3"><ProgressBar value={enrollment.progress_percent} className="flex-1" /><span className="text-sm font-semibold">{enrollment.progress_percent} %</span></div>
              <div className="mt-5">
                <Syllabus sections={detail.sections} lessons={detail.lessons} href={(lesson) => (lesson.locked ? null : `/espace/formations/${enrollment.id}/lecons/${lesson.id}`)} />
              </div>
            </Section>
          )}

          {course.format !== 'online' && (
            <Section title="Séances" description="Présentez votre QR de présence au formateur à chaque séance.">
              <div className="mt-4">
                <SessionList
                  sessions={detail.sessions}
                  extra={(session) => {
                    const item = detail.sessions.find((s) => s.id === session.id)!
                    const live = session.status === 'scheduled' && new Date(session.starts_at).getTime() - 3_600_000 <= now && new Date(session.ends_at).getTime() >= now
                    return (
                      <div className="mt-3 flex flex-wrap items-center gap-2">
                        {item.attended && <Badge tone="success">Présent(e)</Badge>}
                        {access && session.meeting_url && session.status !== 'cancelled' && <a href={session.meeting_url} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary"><Video size={15} />Rejoindre la classe virtuelle <ExternalLink size={13} /></a>}
                        {access && live && !item.attended && enrollment.status === 'active' && session.mode === 'in_person' && features.training_qr_attendance && <SessionQrButton enrollmentId={enrollment.id} sessionId={session.id} label={sessionWhen(session)} />}
                      </div>
                    )
                  }}
                />
              </div>
            </Section>
          )}
        </div>

        <div className="space-y-5">
          <Section title="Attestation" description={detail.certificate_type === 'none' ? 'Cette formation ne délivre pas d’attestation.' : detail.certificate_rule}>
            {enrollment.certificate ? (
              <div className="mt-4 space-y-3">
                <Alert tone={enrollment.certificate.valid ? 'success' : 'error'}>{enrollment.certificate.valid ? `${enrollment.certificate.type_label} délivrée.` : 'Attestation révoquée par l’organisme.'}</Alert>
                <Link href={`/attestations/${enrollment.certificate.code}`} className={primaryButton}><Award size={16} />Voir mon attestation</Link>
              </div>
            ) : (
              <ul className="mt-4 space-y-2">
                {eligibility.lessons.total > 0 && <Condition ok={eligibility.lessons.ok} label={`Leçons terminées : ${eligibility.lessons.done} sur ${eligibility.lessons.total}`} />}
                {eligibility.attendance && <Condition ok={eligibility.attendance.ok} label={`Présence : ${eligibility.attendance.attended} séance(s) sur ${eligibility.attendance.total} tenues (${eligibility.attendance.rate} %, minimum ${eligibility.attendance.required} %)`} />}
                {eligibility.exam && <Condition ok={eligibility.exam.ok} label={`Examen : ${eligibility.exam.score !== null ? `${eligibility.exam.score} %` : 'à passer'} (minimum ${eligibility.exam.required} %)`} />}
                {course.format !== 'online' && !eligibility.completed && <li className="pt-1 text-xs text-muted-foreground">Pour une formation avec séances, l’organisme délivre les attestations après la dernière séance.</li>}
              </ul>
            )}
          </Section>

          {detail.can_review && (
            <Section title="Votre avis" description="Il aide les autres apprenants et l’organisme. Seuls votre prénom et l’initiale de votre nom sont affichés.">
              <div className="mt-4"><ReviewForm enrollmentId={enrollment.id} initial={detail.my_review} /></div>
            </Section>
          )}

          {(enrollment.status === 'active' || enrollment.status === 'pending_payment') && !enrollment.certificate && (
            <div className="px-1"><CancelEnrollment enrollmentId={enrollment.id} paid={enrollment.payment_status === 'paid'} /></div>
          )}
        </div>
      </div>
    </div>
  )
}
