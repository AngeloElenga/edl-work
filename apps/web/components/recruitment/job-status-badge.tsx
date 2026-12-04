import { JOB_STATUS_STYLES } from '@/lib/jobs'

export function JobStatusBadge({ status, label }: { status: string; label: string }) {
  return <span className={`inline-flex shrink-0 rounded-full px-2.5 py-1.5 text-xs font-semibold ${JOB_STATUS_STYLES[status] ?? 'bg-muted text-muted-foreground'}`}>{label}</span>
}
