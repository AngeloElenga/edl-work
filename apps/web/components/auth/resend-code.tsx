'use client'

import * as React from 'react'
import { useAction } from '@/hooks/use-action'
import { useCountdown } from '@/hooks/use-countdown'
import { api } from '@/lib/api/client'

type Purpose = 'verification' | 'login' | 'password_reset'

/** Renvoi d'un code, avec le délai imposé par l'API (60 s entre deux envois). */
export function ResendCode({ identifier, purpose, onSent }: { identifier: string; purpose: Purpose; onSent?: (devCode?: string) => void }) {
  const { seconds, start } = useCountdown(60)
  const { pending, error, run } = useAction()

  const resend = () => run(async () => {
    const body = await api.post<{ data?: { dev_code?: string } }>('/auth/otp/resend', { identifier, purpose })
    start(60)
    onSent?.(body?.data?.dev_code)
  }).then(() => undefined)

  React.useEffect(() => {
    if (error?.retryAfter) start(error.retryAfter)
  }, [error, start])

  return (
    <div className="text-sm">
      {seconds > 0 ? (
        <p className="text-muted-foreground">Vous pourrez demander un nouveau code dans {seconds} s.</p>
      ) : (
        <button type="button" onClick={resend} disabled={pending} className="font-semibold text-primary hover:underline disabled:opacity-60">
          Renvoyer le code
        </button>
      )}
      {error && !error.retryAfter && <p className="mt-1 text-destructive">{error.message}</p>}
    </div>
  )
}
