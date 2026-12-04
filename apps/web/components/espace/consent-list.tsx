'use client'

import * as React from 'react'
import Link from 'next/link'
import { Alert } from '@/components/ui/alert'
import { api, type ApiError } from '@/lib/api/client'
import { formatDate } from '@/lib/format'
import type { Consent } from '@/lib/types/profile'

const LEGAL_LINKS: Record<string, string> = { terms: '/legal/conditions', privacy: '/legal/confidentialite' }

/** Consentements historisés : chaque changement est enregistré avec sa date et sa version. */
export function ConsentList({ consents: initial }: { consents: Consent[] }) {
  const [consents, setConsents] = React.useState(initial)
  const [error, setError] = React.useState<ApiError | null>(null)
  const [busy, setBusy] = React.useState<string | null>(null)

  const change = async (consent: Consent, granted: boolean) => {
    setBusy(consent.type)
    setError(null)
    try {
      await api.put(`/me/consents/${consent.type}`, { granted })
      setConsents(consents.map((item) => (item.type === consent.type ? { ...item, granted, needs_renewal: false, updated_at: new Date().toISOString() } : item)))
    } catch (caught) {
      setError(caught as ApiError)
    } finally {
      setBusy(null)
    }
  }

  return (
    <div className="mt-4 flex flex-col gap-3">
      {error && <Alert tone="error">{error.message}</Alert>}
      {consents.map((consent) => (
        <div key={consent.type} className="flex items-start gap-3 rounded-lg border border-border p-4">
          <input
            type="checkbox"
            id={`consent-${consent.type}`}
            checked={consent.granted && !consent.needs_renewal}
            disabled={busy === consent.type || (consent.required && consent.granted && !consent.needs_renewal)}
            onChange={(e) => change(consent, e.target.checked)}
            className="mt-0.5 size-4 accent-primary"
          />
          <label htmlFor={`consent-${consent.type}`} className="min-w-0 flex-1 text-sm">
            <span className="font-semibold">{consent.label}</span>
            {LEGAL_LINKS[consent.type] && <> · <Link href={LEGAL_LINKS[consent.type]} target="_blank" className="text-primary underline">lire</Link></>}
            <span className="mt-1 block text-xs text-muted-foreground">
              {consent.required ? 'Obligatoire pour utiliser la plateforme' : 'Facultatif, modifiable à tout moment'}
              {consent.updated_at && ` · mis à jour le ${formatDate(consent.updated_at)}`}
            </span>
            {consent.needs_renewal && <span className="mt-1 block text-xs font-semibold text-amber-700 dark:text-amber-300">Une nouvelle version est disponible : cochez pour l’accepter.</span>}
          </label>
        </div>
      ))}
    </div>
  )
}
