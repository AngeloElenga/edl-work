import * as React from 'react'
import { AlertCircle, AlertTriangle, CheckCircle2, Info } from 'lucide-react'
import { cn } from '@/lib/utils'

const styles = {
  error: { box: 'border-destructive/25 bg-destructive/5 text-destructive', icon: AlertCircle },
  success: { box: 'border-emerald-600/25 bg-emerald-50 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300', icon: CheckCircle2 },
  info: { box: 'border-primary/20 bg-secondary text-foreground', icon: Info },
  warning: { box: 'border-amber-500/30 bg-amber-50 text-amber-900 dark:bg-amber-500/10 dark:text-amber-200', icon: AlertTriangle },
}

export function Alert({ tone = 'info', className, children }: { tone?: keyof typeof styles; className?: string; children: React.ReactNode }) {
  const { box, icon: Icon } = styles[tone]
  return (
    <div role={tone === 'error' ? 'alert' : 'status'} className={cn('flex gap-2.5 rounded-lg border px-3.5 py-3 text-sm leading-relaxed', box, className)}>
      <Icon className="mt-0.5 size-4 shrink-0" aria-hidden />
      <div>{children}</div>
    </div>
  )
}
