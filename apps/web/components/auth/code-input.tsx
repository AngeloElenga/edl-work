'use client'

import * as React from 'react'
import { inputClass } from '@/components/ui/input'
import { cn } from '@/lib/utils'

/** Champ pour un code à 6 chiffres (rempli automatiquement depuis le SMS sur mobile). */
export function CodeInput({ id, value, onChange, invalid, autoFocus = true }: { id: string; value: string; onChange: (value: string) => void; invalid?: boolean; autoFocus?: boolean }) {
  return (
    <input
      id={id}
      name={id}
      value={value}
      onChange={(event) => onChange(event.target.value.replace(/\D/g, '').slice(0, 6))}
      inputMode="numeric"
      autoComplete="one-time-code"
      pattern="\d{6}"
      maxLength={6}
      autoFocus={autoFocus}
      required
      aria-invalid={invalid || undefined}
      aria-describedby={invalid ? `${id}-error` : undefined}
      placeholder="••••••"
      className={cn(inputClass, 'h-14 text-center font-mono text-2xl tracking-[.5em]')}
    />
  )
}
