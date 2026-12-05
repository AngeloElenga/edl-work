import Link from 'next/link'
import { BadgeCheck, MapPin } from 'lucide-react'
import { OrganizationLogo } from '@/components/jobs/organization-logo'
import type { Organization } from '@/lib/types/user'
import { placeLabel } from '@/lib/geo'

export function OrganizationCard({ organization }: { organization: Organization }) {
  return (
    <article className="relative flex gap-4 rounded-xl border border-border bg-card p-5 transition-shadow hover:shadow-md">
      <OrganizationLogo name={organization.name} url={organization.logo_url} />
      <div className="min-w-0 flex-1">
        <h3 className="flex items-center gap-1 font-semibold">
          <Link href={`/entreprises/${organization.slug}`} className="truncate after:absolute after:inset-0 hover:text-primary">{organization.name}</Link>
          {organization.verified && <BadgeCheck className="size-4 shrink-0 text-primary" aria-label="Organisation vérifiée" />}
        </h3>
        <p className="text-sm text-muted-foreground">{[organization.type_label, organization.sector_label].filter(Boolean).join(' · ')}</p>
        {placeLabel(organization.location) && (
          <p className="mt-1 flex items-center gap-1 text-sm text-muted-foreground"><MapPin className="size-3.5" aria-hidden />{placeLabel(organization.location)}</p>
        )}
      </div>
    </article>
  )
}
