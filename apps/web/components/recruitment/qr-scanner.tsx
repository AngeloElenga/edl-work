'use client'

import * as React from 'react'
import jsQR from 'jsqr'
import { CameraOff, CheckCircle2, XCircle } from 'lucide-react'
import { primaryButton } from '@/components/espace/ui'
import { api, ApiError } from '@/lib/api/client'
import type { ManagedInterview } from '@/lib/types/recruitment'

type Result = { ok: true; title: string; detail: string } | { ok: false; message: string }

type Detector = { detect: (source: CanvasImageSource) => Promise<{ rawValue: string }[]> }
declare global {
  interface Window { BarcodeDetector?: new (options: { formats: string[] }) => Detector }
}

/**
 * Scanne le QR de présence du candidat avec la caméra.
 * Utilise le détecteur du navigateur quand il existe (Chrome Android), sinon jsQR (iPhone…).
 */
export function QrScanner({ mode = 'interview' }: { mode?: 'interview' | 'session' | 'mission' }) {
  const video = React.useRef<HTMLVideoElement>(null)
  const canvas = React.useRef<HTMLCanvasElement>(null)
  const busy = React.useRef(false)
  const [active, setActive] = React.useState(false)
  const [cameraError, setCameraError] = React.useState<string | null>(null)
  const [result, setResult] = React.useState<Result | null>(null)
  // Mission : position jointe au pointage seulement si le prestataire l'accepte, au moment du scan.
  const [withPosition, setWithPosition] = React.useState(false)
  const position = React.useRef<{ latitude: number; longitude: number } | null>(null)

  React.useEffect(() => {
    if (mode !== 'mission' || !withPosition || !navigator.geolocation) { position.current = null; return }
    const watch = navigator.geolocation.watchPosition(
      ({ coords }) => { position.current = { latitude: Number(coords.latitude.toFixed(6)), longitude: Number(coords.longitude.toFixed(6)) } },
      () => { position.current = null },
      { enableHighAccuracy: true, maximumAge: 30_000, timeout: 20_000 },
    )
    return () => navigator.geolocation.clearWatch(watch)
  }, [mode, withPosition])

  const checkIn = React.useCallback(async (token: string) => {
    busy.current = true
    try {
      if (mode === 'mission') {
        const body = await api.post<{ data: { title: string; distance_m: number | null } }>('/contracts/check-in', { token, ...(position.current ?? {}) })
        setResult({ ok: true, title: 'Arrivée enregistrée.', detail: body.data.title + (body.data.distance_m !== null ? ` · à environ ${body.data.distance_m} m du lieu indiqué` : '') })
      } else if (mode === 'session') {
        const body = await api.post<{ data: { full_name: string; edl_id: string } }>('/manage/sessions/check-in', { token })
        setResult({ ok: true, title: `${body.data.full_name} est présent(e).`, detail: body.data.edl_id })
      } else {
        const body = await api.post<{ data: ManagedInterview }>('/manage/interviews/check-in', { token })
        setResult({ ok: true, title: `${body.data.candidate.full_name} est arrivé(e).`, detail: body.data.job.title })
      }
    } catch (caught) {
      setResult({ ok: false, message: caught instanceof ApiError ? caught.message : 'QR illisible.' })
    }
    window.setTimeout(() => { busy.current = false }, 3000)
  }, [mode])

  React.useEffect(() => {
    if (!active) return
    let stream: MediaStream | null = null
    let frame = 0
    let stopped = false
    const detector = window.BarcodeDetector ? new window.BarcodeDetector({ formats: ['qr_code'] }) : null

    const scan = async () => {
      if (stopped) return
      const element = video.current
      if (element && element.readyState >= 2 && !busy.current) {
        let value: string | undefined
        if (detector) {
          value = (await detector.detect(element).catch(() => []))[0]?.rawValue
        } else if (canvas.current) {
          const context = canvas.current.getContext('2d', { willReadFrequently: true })
          canvas.current.width = element.videoWidth
          canvas.current.height = element.videoHeight
          context?.drawImage(element, 0, 0)
          const image = context?.getImageData(0, 0, element.videoWidth, element.videoHeight)
          value = image ? jsQR(image.data, image.width, image.height)?.data : undefined
        }
        if (value) await checkIn(value)
      }
      frame = window.requestAnimationFrame(scan)
    }

    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false })
      .then((media) => {
        stream = media
        if (video.current) {
          video.current.srcObject = media
          video.current.play().catch(() => undefined)
        }
        frame = window.requestAnimationFrame(scan)
      })
      .catch(() => {
        setCameraError('Caméra inaccessible. Autorisez la caméra pour ce site dans les réglages du navigateur.')
        setActive(false)
      })

    return () => {
      stopped = true
      window.cancelAnimationFrame(frame)
      stream?.getTracks().forEach((track) => track.stop())
    }
  }, [active, checkIn])

  const start = () => {
    setCameraError(null)
    if (!window.isSecureContext || !navigator.mediaDevices) {
      setCameraError('La caméra n’est accessible que sur une connexion sécurisée (https).')
      return
    }
    setActive(true)
  }

  return (
    <div className="max-w-md">
      <div className="relative aspect-square overflow-hidden rounded-xl bg-[#0b1424]">
        <video ref={video} playsInline muted className={active ? 'size-full object-cover' : 'hidden'} />
        <canvas ref={canvas} className="hidden" />
        {!active && <div className="flex size-full flex-col items-center justify-center gap-3 p-6 text-center text-white/80"><CameraOff size={32} /><p className="text-sm">Caméra arrêtée</p></div>}
        {active && <div className="pointer-events-none absolute inset-10 rounded-xl border-2 border-white/70" />}
      </div>
      <div className="mt-4 flex gap-2">
        {active
          ? <button type="button" onClick={() => setActive(false)} className="rounded-lg border border-border px-4 py-3 text-sm font-semibold hover:bg-muted">Arrêter la caméra</button>
          : <button type="button" onClick={start} className={primaryButton}>Démarrer la caméra</button>}
      </div>
      {mode === 'mission' && (
        <label className="mt-4 flex items-start gap-3 text-sm">
          <input type="checkbox" checked={withPosition} onChange={(e) => setWithPosition(e.target.checked)} className="mt-0.5 size-4 accent-primary" />
          <span>Joindre ma position à ce pointage <span className="block text-xs text-muted-foreground">Facultatif. Elle est enregistrée une seule fois, au moment du scan, et sert de preuve de présence en cas de désaccord. Aucun suivi.</span></span>
        </label>
      )}
      {cameraError && <p role="alert" className="mt-3 text-sm text-destructive">{cameraError}</p>}
      {result && (
        <div role="status" className={`mt-4 flex items-start gap-3 rounded-xl border p-4 ${result.ok ? 'border-emerald-600/25 bg-emerald-50 text-emerald-900 dark:bg-emerald-500/10 dark:text-emerald-200' : 'border-destructive/25 bg-destructive/5 text-destructive'}`}>
          {result.ok ? <CheckCircle2 className="mt-0.5 shrink-0" /> : <XCircle className="mt-0.5 shrink-0" />}
          <div className="text-sm">
            {result.ok ? <><p className="font-bold">{result.title}</p><p>{result.detail}</p></> : <p className="font-semibold">{result.message}</p>}
          </div>
        </div>
      )}
    </div>
  )
}
