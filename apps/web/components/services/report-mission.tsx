'use client'

import * as React from 'react'
import { Flag } from 'lucide-react'
import { ReportDialog } from '@/components/common/report-dialog'
import { useSession } from '@/components/providers/session-provider'

export function ReportMission({ id, label }: { id: string; label: string }) {
  const { user } = useSession()
  const [open, setOpen] = React.useState(false)
  if (!user) return null

  return (
    <>
      <button type="button" onClick={() => setOpen(true)} className="flex items-center gap-1.5 text-xs text-muted-foreground hover:text-destructive"><Flag size={14} />Signaler cette mission</button>
      <ReportDialog open={open} onClose={() => setOpen(false)} subject={{ type: 'mission', id, label }} />
    </>
  )
}
