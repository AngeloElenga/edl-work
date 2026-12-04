import * as React from 'react'
import { cn } from '@/lib/utils'

type FieldProps = {
  label: React.ReactNode
  htmlFor: string
  error?: string
  hint?: React.ReactNode
  className?: string
  children: React.ReactNode
}

/** Libellé, champ, aide et message d'erreur, reliés pour les lecteurs d'écran. */
export function Field({ label, htmlFor, error, hint, className, children }: FieldProps) {
  return (
    <div className={cn('space-y-1.5', className)}>
      <label htmlFor={htmlFor} className="block text-sm font-semibold text-foreground">{label}</label>
      {children}
      {error ? (
        <p id={`${htmlFor}-error`} role="alert" className="text-sm text-destructive">{error}</p>
      ) : hint ? (
        <p id={`${htmlFor}-hint`} className="text-sm text-muted-foreground">{hint}</p>
      ) : null}
    </div>
  )
}

/** Attributs à poser sur le champ lui-même. */
export function fieldProps(id: string, error?: string) {
  return {
    id,
    name: id,
    'aria-invalid': error ? true : undefined,
    'aria-describedby': error ? `${id}-error` : undefined,
  } as const
}
