import type { Interview } from '@/lib/types/profile'

const STYLES: Record<Interview['status'], string> = {
  proposed: 'bg-accent text-foreground',
  reschedule_requested: 'bg-secondary text-primary',
  confirmed: 'bg-secondary text-primary',
  completed: 'bg-muted text-muted-foreground',
  no_show: 'bg-destructive/10 text-destructive',
  cancelled: 'bg-muted text-muted-foreground',
}

export function InterviewStatusBadge({ interview }: { interview: Interview }) {
  return <span className={`inline-flex shrink-0 rounded-full px-2.5 py-1.5 text-xs font-semibold ${STYLES[interview.status]}`}>{interview.status_label}</span>
}
