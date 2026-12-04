'use client'

import * as React from 'react'
import { Flag } from 'lucide-react'
import { useSession } from '@/components/providers/session-provider'
import { ReportDialog } from './report-dialog'

export function ReportProfile({ edlId, name }: { edlId: string; name: string }) {
  const { user } = useSession()
  const [open, setOpen] = React.useState(false)
  if (!user || user.edl_id === edlId) return null

  return (
    <>
      <button type="button" onClick={() => setOpen(true)} className="flex items-center gap-1.5 text-xs text-muted-foreground hover:text-destructive"><Flag size={14} />Signaler ce profil</button>
      <ReportDialog open={open} onClose={() => setOpen(false)} subject={{ type: 'user', id: edlId, label: name }} />
    </>
  )
}
