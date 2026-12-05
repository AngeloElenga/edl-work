'use client'

import * as React from 'react'
import { AlertCircle, CheckCircle2, Info, X } from 'lucide-react'
import { dismissToast, toastStore, type ToastTone } from '@/lib/toast'
import { cn } from '@/lib/utils'

const STYLES: Record<ToastTone, { box: string; icon: typeof Info }> = {
  success: { box: 'border-emerald-500/30 text-foreground', icon: CheckCircle2 },
  error: { box: 'border-destructive/40 text-foreground', icon: AlertCircle },
  info: { box: 'border-primary/30 text-foreground', icon: Info },
}
const ICON_COLORS: Record<ToastTone, string> = { success: 'text-emerald-600', error: 'text-destructive', info: 'text-primary' }

/** Zone des messages éphémères, en haut et au centre de l'écran (annoncés aux lecteurs d'écran). */
export function Toaster() {
  const items = React.useSyncExternalStore(toastStore.subscribe, toastStore.snapshot, toastStore.server)

  return (
    <div aria-live="polite" className="pointer-events-none fixed inset-x-0 top-3 z-[100] flex flex-col items-center gap-2 px-3">
      {items.map(({ id, tone, message }) => {
        const Icon = STYLES[tone].icon
        return (
          <div key={id} role={tone === 'error' ? 'alert' : 'status'} className={cn('pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-xl border bg-card px-4 py-3 text-sm shadow-lg animate-in fade-in slide-in-from-top-2', STYLES[tone].box)}>
            <Icon size={18} className={cn('mt-0.5 shrink-0', ICON_COLORS[tone])} aria-hidden />
            <p className="min-w-0 flex-1 leading-6">{message}</p>
            <button type="button" onClick={() => dismissToast(id)} aria-label="Fermer le message" className="-mr-1 rounded-md p-1 text-muted-foreground hover:bg-muted"><X size={15} /></button>
          </div>
        )
      })}
    </div>
  )
}
