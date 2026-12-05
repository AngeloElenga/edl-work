import Link from 'next/link'
import { ArrowUpRight, Award, BadgeCheck, CalendarDays, MapPin, MonitorPlay, Star } from 'lucide-react'
import { formatDate, initials } from '@/lib/format'
import { mediaUrl } from '@/lib/media'
import { coursePrice } from '@/lib/trainings'
import type { CourseCard as Card } from '@/lib/types/trainings'

export function CourseCard({ course, footer }: { course: Card; footer?: React.ReactNode }) {
  const cover = mediaUrl(course.cover_url)

  return (
    <article className="group flex h-full flex-col overflow-hidden rounded-xl border border-border bg-card transition-all hover:-translate-y-1 hover:shadow-lg hover:shadow-primary/5">
      <Link href={`/formations/${course.slug}`} className="relative block aspect-[16/8] bg-secondary" tabIndex={-1} aria-hidden>
        {cover ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img src={cover} alt="" className="size-full object-cover" loading="lazy" />
        ) : (
          <span className="flex size-full items-center justify-center text-primary/70"><MonitorPlay size={34} /></span>
        )}
        <span className="absolute left-3 top-3 rounded-md bg-card/95 px-2 py-1 text-xs font-semibold text-primary shadow-sm">{course.format_label}</span>
      </Link>
      <div className="flex flex-1 flex-col p-5">
        <p className="flex items-center gap-1.5 text-sm text-muted-foreground">
          {course.organization.logo_url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={mediaUrl(course.organization.logo_url)!} alt="" className="size-5 rounded object-contain" loading="lazy" />
          ) : (
            <span className="flex size-5 items-center justify-center rounded bg-secondary text-[9px] font-bold text-primary">{initials(course.organization.name)}</span>
          )}
          <span className="truncate">{course.organization.name}</span>
          {course.organization.verified && <BadgeCheck size={14} className="shrink-0 text-primary" aria-label="Organisation vérifiée" />}
        </p>
        <h3 className="mt-2 text-lg font-bold leading-snug tracking-tight"><Link href={`/formations/${course.slug}`} className="hover:text-primary">{course.title}</Link></h3>
        <p className="mt-2 line-clamp-2 text-sm leading-6 text-muted-foreground">{course.summary}</p>
        <div className="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-sm text-muted-foreground">
          {course.next_session && (
            <span className="inline-flex items-center gap-1.5"><CalendarDays size={15} />{formatDate(course.next_session.starts_at, { day: 'numeric', month: 'short' })}</span>
          )}
          {course.next_session?.city && <span className="inline-flex items-center gap-1.5"><MapPin size={15} />{course.next_session.city}</span>}
          {course.rating.count > 0 && course.rating.average !== null && (
            <span className="inline-flex items-center gap-1.5"><Star size={15} className="fill-amber-400 text-amber-400" />{course.rating.average.toLocaleString('fr-FR')} ({course.rating.count})</span>
          )}
        </div>
        <div className="mt-4 flex flex-wrap gap-2">
          {course.category && <span className="rounded-md bg-secondary px-2.5 py-1.5 text-xs font-medium text-primary">{course.category.name}</span>}
          <span className="rounded-md bg-muted px-2.5 py-1.5 text-xs font-medium text-muted-foreground">{course.level_label}</span>
          {course.certificate_type !== 'none' && <span className="inline-flex items-center gap-1 rounded-md bg-muted px-2.5 py-1.5 text-xs font-medium text-muted-foreground"><Award size={13} />Attestation</span>}
        </div>
        <div className="min-h-5 flex-1" />
        <div className="flex items-end justify-between gap-2 border-t border-border pt-4">
          <div>
            <p className="text-sm font-semibold">{coursePrice(course.price)}</p>
            {course.duration_hours && <p className="mt-1 text-xs text-muted-foreground">{course.duration_hours} h de formation</p>}
          </div>
          {footer ?? <Link href={`/formations/${course.slug}`} aria-label={`Voir ${course.title}`} className="flex size-9 items-center justify-center rounded-lg border border-border text-primary transition-colors hover:bg-secondary"><ArrowUpRight size={18} /></Link>}
        </div>
      </div>
    </article>
  )
}
