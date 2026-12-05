import Link from 'next/link'
import { ArrowUpRight, BadgeCheck, BriefcaseBusiness, MapPin } from 'lucide-react'
import { formatRelative, formatSalary, initials } from '@/lib/format'
import { mediaUrl } from '@/lib/media'
import type { Job } from '@/lib/types/jobs'
import { placeLabel } from '@/lib/geo'

export function JobCard({ job }: { job: Job }) {
  const salary = formatSalary(job.salary)
  const place = placeLabel(job.location) || (job.workplace_type === 'remote' ? 'Télétravail' : 'Lieu non précisé')

  return (
    <article className="group flex h-full flex-col rounded-xl border border-border bg-card p-5 transition-all hover:-translate-y-1 hover:shadow-lg hover:shadow-primary/5">
      <div className="flex items-start justify-between gap-3">
        {job.organization.logo_url ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img src={mediaUrl(job.organization.logo_url)!} alt="" className="size-12 rounded-xl border border-border bg-card object-contain" loading="lazy" />
        ) : (
          <div className="flex size-12 items-center justify-center rounded-xl bg-secondary text-sm font-bold text-primary">{initials(job.organization.name)}</div>
        )}
        {job.organization.verified && (
          <span className="inline-flex items-center gap-1 rounded-md bg-secondary px-2 py-1 text-xs font-medium text-primary"><BadgeCheck size={13} />Vérifiée</span>
        )}
      </div>
      <p className="mt-5 text-sm text-muted-foreground">{job.organization.name}</p>
      <h3 className="mt-1 text-lg font-bold tracking-tight"><Link href={`/emplois/${job.slug}`} className="hover:text-primary">{job.title}</Link></h3>
      <div className="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-sm text-muted-foreground">
        <span className="inline-flex items-center gap-1.5"><MapPin size={15} />{place}{job.distance_km !== undefined && ` · ${job.distance_km} km`}</span>
        <span className="inline-flex items-center gap-1.5"><BriefcaseBusiness size={15} />{job.contract_type_label}</span>
      </div>
      <div className="mt-5 flex flex-wrap gap-2">
        {job.category && <span className="rounded-md bg-secondary px-2.5 py-1.5 text-xs font-medium text-primary">{job.category.name}</span>}
        <span className="rounded-md bg-muted px-2.5 py-1.5 text-xs font-medium text-muted-foreground">{job.workplace_type_label}</span>
      </div>
      <div className="mt-5 flex items-end justify-between gap-2 border-t border-border pt-4">
        <div>
          <p className="text-sm font-semibold">{salary ?? 'Salaire non communiqué'}</p>
          <p className="mt-1 text-xs text-muted-foreground">Publiée {formatRelative(job.published_at)}</p>
        </div>
        <Link href={`/emplois/${job.slug}`} aria-label={`Voir ${job.title}`} className="flex size-9 items-center justify-center rounded-lg border border-border text-primary transition-colors hover:bg-secondary"><ArrowUpRight size={18} /></Link>
      </div>
    </article>
  )
}
