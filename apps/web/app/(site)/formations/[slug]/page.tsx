import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowLeft, Award, BadgeCheck, CalendarClock, Clock, Globe2, GraduationCap, Layers, Star, Users } from 'lucide-react'
import { Avatar } from '@/components/espace/avatar'
import { EnrollActions } from '@/components/trainings/enroll-actions'
import { SessionList } from '@/components/trainings/session-list'
import { Syllabus } from '@/components/trainings/syllabus'
import { formatDate, formatRelative } from '@/lib/format'
import { mediaUrl } from '@/lib/media'
import { serverApi, serverData } from '@/lib/server/api'
import { coursePrice, duration, LANGUAGES } from '@/lib/trainings'
import type { Course } from '@/lib/types/trainings'

type Props = { params: Promise<{ slug: string }> }
type Review = { id: number; rating: number; comment: string | null; author: string; created_at: string | null }

const getCourse = (slug: string) => serverData<Course>(`/courses/${encodeURIComponent(slug)}`)

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const course = await getCourse((await params).slug)
  return course ? { title: `${course.title} — ${course.organization.name}`, description: course.summary } : { title: 'Formation introuvable' }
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

export default async function CoursePage({ params }: Props) {
  const { slug } = await params
  const course = await getCourse(slug)
  if (!course) notFound()

  const reviews = course.visibility === 'public' ? await serverApi<{ data: Review[] }>(`/courses/${encodeURIComponent(slug)}/reviews`) : null
  const cover = mediaUrl(course.cover_url)
  const upcoming = course.sessions.filter((session) => session.status === 'scheduled')
  const totalMinutes = course.syllabus.duration_minutes

  return (
    <div className="container-site py-12">
      <Link href="/formations" className="inline-flex items-center gap-2 text-sm font-semibold text-primary"><ArrowLeft size={16} /> Retour aux formations</Link>
      <div className="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-[2fr_1fr]">
        <article className="overflow-hidden rounded-xl border border-border bg-card">
          {cover && (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={cover} alt="" className="aspect-[16/6] w-full object-cover" />
          )}
          <div className="p-7">
            <div className="flex flex-wrap gap-2">
              <span className="rounded-md bg-secondary px-3 py-1 text-xs font-semibold text-primary">{course.format_label}</span>
              <span className="rounded-md bg-muted px-3 py-1 text-xs font-semibold text-muted-foreground">{course.level_label}</span>
              {course.category && <span className="rounded-md bg-muted px-3 py-1 text-xs font-semibold text-muted-foreground">{course.category.name}</span>}
              {course.visibility === 'internal' && <span className="rounded-md bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">Formation interne</span>}
            </div>
            <h1 className="mt-5 text-3xl font-bold">{course.title}</h1>
            <p className="mt-2 text-muted-foreground">
              <Link href={`/entreprises/${course.organization.slug}`} className="inline-flex items-center gap-1 hover:text-primary">
                {course.organization.name}{course.organization.verified && <BadgeCheck size={16} className="text-primary" aria-label="Organisation vérifiée" />}
              </Link>
              {course.rating.count > 0 && course.rating.average !== null && (
                <span className="ml-3 inline-flex items-center gap-1"><Star size={15} className="fill-amber-400 text-amber-400" />{course.rating.average.toLocaleString('fr-FR')} · {course.rating.count} avis</span>
              )}
            </p>
            <p className="mt-5 text-lg leading-8">{course.summary}</p>

            <Block title="À propos de cette formation" text={course.description} />
            <Block title="Ce que vous saurez faire" text={course.objectives} />
            <Block title="Prérequis" text={course.prerequisites} />
            <Block title="Pour qui ?" text={course.audience} />

            {course.skills.length > 0 && (
              <div className="mt-8 border-t border-border pt-7">
                <h2 className="text-xl font-bold">Compétences travaillées</h2>
                <div className="mt-4 flex flex-wrap gap-2">
                  {course.skills.map((skill) => <span key={skill} className="rounded-md bg-secondary px-2.5 py-1.5 text-xs font-medium text-primary">{skill}</span>)}
                </div>
              </div>
            )}

            {course.syllabus.lessons_count > 0 && (
              <div className="mt-8 border-t border-border pt-7">
                <h2 className="text-xl font-bold">Programme</h2>
                <p className="mb-4 mt-1 text-sm text-muted-foreground">{course.syllabus.lessons_count} leçon{course.syllabus.lessons_count > 1 ? 's' : ''}{totalMinutes ? ` · ${duration(totalMinutes)}` : ''}</p>
                <Syllabus sections={course.syllabus.sections} lessons={course.syllabus.lessons} href={(lesson) => (lesson.is_preview ? `/formations/${course.slug}/apercu/${lesson.id}` : null)} />
              </div>
            )}

            {course.format !== 'online' && (
              <div className="mt-8 border-t border-border pt-7">
                <h2 className="text-xl font-bold">Séances</h2>
                <p className="mb-4 mt-1 text-sm text-muted-foreground">Les liens des classes virtuelles sont communiqués aux inscrits. La présence est enregistrée par QR code.</p>
                <SessionList sessions={course.sessions} />
              </div>
            )}

            {course.instructors.length > 0 && (
              <div className="mt-8 border-t border-border pt-7">
                <h2 className="text-xl font-bold">Formateurs</h2>
                <ul className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                  {course.instructors.map((instructor) => (
                    <li key={instructor.edl_id}>
                      <Link href={`/profils/${instructor.edl_id}`} className="flex items-center gap-3 rounded-xl border border-border p-3 hover:bg-muted">
                        <Avatar name={instructor.full_name} url={instructor.avatar_url} className="size-11 rounded-full text-sm" />
                        <span className="min-w-0">
                          <span className="block truncate font-semibold">{instructor.full_name}</span>
                          {instructor.headline && <span className="block truncate text-sm text-muted-foreground">{instructor.headline}</span>}
                        </span>
                      </Link>
                    </li>
                  ))}
                </ul>
              </div>
            )}

            {reviews && reviews.data.length > 0 && (
              <div className="mt-8 border-t border-border pt-7">
                <h2 className="text-xl font-bold">Avis des apprenants</h2>
                <ul className="mt-4 space-y-4">
                  {reviews.data.map((review) => (
                    <li key={review.id} className="rounded-xl bg-muted/50 p-4">
                      <p className="flex items-center gap-2 text-sm">
                        <span className="flex" aria-label={`${review.rating} sur 5`}>{[1, 2, 3, 4, 5].map((n) => <Star key={n} size={14} className={n <= review.rating ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground'} />)}</span>
                        <span className="font-semibold">{review.author}</span>
                        <span className="text-muted-foreground">{formatRelative(review.created_at)}</span>
                      </p>
                      {review.comment && <p className="mt-2 text-sm leading-6">{review.comment}</p>}
                    </li>
                  ))}
                </ul>
              </div>
            )}
          </div>
        </article>

        <aside className="h-fit rounded-xl border border-border bg-card p-7 lg:sticky lg:top-6">
          <p className="text-2xl font-bold">{coursePrice(course.price)}</p>
          <div className="mt-5 flex flex-col gap-4 text-sm text-muted-foreground">
            <span className="flex gap-2"><Layers size={17} className="shrink-0" />{course.format_label}</span>
            {course.duration_hours && <span className="flex gap-2"><Clock size={17} className="shrink-0" />{course.duration_hours} h de formation</span>}
            <span className="flex gap-2"><Globe2 size={17} className="shrink-0" />{LANGUAGES[course.language] ?? course.language}</span>
            {upcoming[0] && <span className="flex gap-2"><CalendarClock size={17} className="shrink-0" />Prochaine séance le {formatDate(upcoming[0].starts_at)}</span>}
            {course.capacity !== null && <span className="flex gap-2"><Users size={17} className="shrink-0" />{course.seats_left === 0 ? 'Complet' : `${course.seats_left} place${(course.seats_left ?? 0) > 1 ? 's' : ''} restante${(course.seats_left ?? 0) > 1 ? 's' : ''} sur ${course.capacity}`}</span>}
            {course.enrollment_deadline && <span className="flex gap-2"><GraduationCap size={17} className="shrink-0" />Inscriptions jusqu’au {formatDate(course.enrollment_deadline)}</span>}
            <span className="flex gap-2"><Award size={17} className="shrink-0" /><span><span className="font-medium text-foreground">{course.certificate_label}</span>{course.certificate_type !== 'none' && <><br />{course.certificate_rule}</>}</span></span>
          </div>
          <div className="mt-6"><EnrollActions course={course} /></div>
          {course.certificate_type !== 'none' && <p className="mt-5 text-xs leading-5 text-muted-foreground">Les attestations sont délivrées par l’organisme et vérifiables en ligne grâce à leur code. Elles ne sont pas des diplômes d’État.</p>}
        </aside>
      </div>
    </div>
  )
}
