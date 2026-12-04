'use client'

import * as React from 'react'
import { X } from 'lucide-react'
import { cn } from '@/lib/utils'

/** Fenêtre modale basée sur <dialog> : piège du focus, touche Échap et fond gérés par le navigateur. */
export function Dialog({ open, onClose, title, children, className }: { open: boolean; onClose: () => void; title: string; children: React.ReactNode; className?: string }) {
  const ref = React.useRef<HTMLDialogElement>(null)

  React.useEffect(() => {
    const dialog = ref.current
    if (!dialog) return
    if (open && !dialog.open) dialog.showModal()
    if (!open && dialog.open) dialog.close()
  }, [open])

  return (
    <dialog
      ref={ref}
      onClose={onClose}
      onClick={(event) => { if (event.target === ref.current) onClose() }}
      aria-labelledby="dialog-title"
      className={cn('m-auto w-[min(100%-2rem,560px)] rounded-2xl border border-border bg-card p-0 text-foreground shadow-xl backdrop:bg-[#0d2240]/50', className)}
    >
      {open && (
        <div className="max-h-[85dvh] overflow-y-auto p-6">
          <div className="mb-5 flex items-start justify-between gap-4">
            <h2 id="dialog-title" className="text-lg font-bold">{title}</h2>
            <button type="button" onClick={onClose} aria-label="Fermer" className="-m-1 rounded-lg p-1 hover:bg-muted"><X className="size-5" /></button>
          </div>
          {children}
        </div>
      )}
    </dialog>
  )
}
