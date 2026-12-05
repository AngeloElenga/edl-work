'use client'

import * as React from 'react'
import QRCode from 'qrcode'
import { QrCode, RefreshCw } from 'lucide-react'
import { api } from '@/lib/api/client'

/**
 * QR de présence à montrer à l'accueil le jour de l'entretien.
 * Il n'est valable que deux minutes : il se renouvelle tout seul tant que la page est ouverte.
 */
export function CheckInQr({ interviewId, url }: { interviewId?: string; url?: string }) {
  const endpoint = url ?? `/me/interviews/${interviewId}/qr`
  const [svg, setSvg] = React.useState<string | null>(null)
  const [error, setError] = React.useState<string | null>(null)
  const [expiresIn, setExpiresIn] = React.useState(0)

  const load = React.useCallback(async () => {
    try {
      const body = await api.get<{ data: { token: string; expires_in: number } }>(endpoint)
      setSvg(await QRCode.toString(body.data.token, { type: 'svg', margin: 1, width: 240, errorCorrectionLevel: 'M' }))
      setExpiresIn(body.data.expires_in)
      setError(null)
    } catch (caught) {
      setSvg(null)
      setError(caught instanceof Error ? caught.message : 'QR indisponible.')
    }
  }, [endpoint])

  React.useEffect(() => { load() }, [load])

  React.useEffect(() => {
    if (!svg) return
    if (expiresIn <= 10) { load(); return }
    const timer = window.setTimeout(() => setExpiresIn((value) => value - 1), 1000)
    return () => window.clearTimeout(timer)
  }, [svg, expiresIn, load])

  return (
    <div className="flex flex-col items-center text-center">
      {svg ? (
        <div className="rounded-xl bg-white p-3" aria-label="QR code de présence" role="img" dangerouslySetInnerHTML={{ __html: svg }} />
      ) : (
        <div className="flex size-60 items-center justify-center rounded-xl bg-muted text-muted-foreground"><QrCode size={40} /></div>
      )}
      {svg && <p className="mt-3 text-xs text-muted-foreground">Se renouvelle automatiquement · {expiresIn} s</p>}
      {error && (
        <div className="mt-3 space-y-2">
          <p className="text-sm text-destructive">{error}</p>
          <button type="button" onClick={load} className="inline-flex items-center gap-1 text-sm font-semibold text-primary"><RefreshCw size={14} />Réessayer</button>
        </div>
      )}
    </div>
  )
}
