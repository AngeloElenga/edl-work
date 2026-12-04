import { Badge } from '@/components/ui/badge'
import type { ApplicationStatus } from '@/lib/types/applications'

const TONES: Record<ApplicationStatus, 'neutral' | 'primary' | 'success' | 'warning' | 'danger'> = {
  new: 'neutral',
  preselected: 'primary',
  assessment: 'primary',
  interview_scheduled: 'warning',
  interview_done: 'primary',
  final_selection: 'primary',
  offer: 'success',
  hired: 'success',
  rejected: 'danger',
  closed: 'neutral',
  withdrawn: 'neutral',
}

export function ApplicationStatusBadge({ status, label }: { status: ApplicationStatus; label: string }) {
  return <Badge tone={TONES[status] ?? 'neutral'} className="shrink-0">{label}</Badge>
}
