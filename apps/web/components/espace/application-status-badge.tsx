import type { ApplicationStatus } from '@/lib/types/applications'

const STYLES: Record<ApplicationStatus, string> = {
  new: 'bg-secondary text-primary',
  preselected: 'bg-secondary text-primary',
  assessment: 'bg-secondary text-primary',
  interview_scheduled: 'bg-accent text-foreground',
  interview_done: 'bg-accent text-foreground',
  final_selection: 'bg-accent text-foreground',
  offer: 'bg-accent text-foreground',
  hired: 'bg-accent text-foreground',
  rejected: 'bg-muted text-muted-foreground',
  closed: 'bg-muted text-muted-foreground',
  withdrawn: 'bg-muted text-muted-foreground',
}

export function ApplicationStatusBadge({ status, label }: { status: ApplicationStatus; label: string }) {
  return <span className={`inline-flex shrink-0 rounded-full px-2.5 py-1.5 text-xs font-semibold ${STYLES[status] ?? 'bg-muted text-muted-foreground'}`}>{label}</span>
}
