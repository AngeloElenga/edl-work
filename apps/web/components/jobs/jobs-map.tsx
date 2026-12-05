'use client'

import * as React from 'react'
import 'leaflet/dist/leaflet.css'
import type { Map as LeafletMap } from 'leaflet'
import type { Job } from '@/lib/types/jobs'

/** Centre de Kinshasa (Gombe), utilisé si aucune offre n'a de position. */
const KINSHASA: [number, number] = [-4.325, 15.322]

const escape = (value: string) => value.replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]!)

/**
 * Carte des offres (OpenStreetMap). Leaflet est chargé seulement quand la carte s'affiche,
 * pour garder les autres pages légères sur une connexion faible.
 */
export function JobsMap({ jobs }: { jobs: Job[] }) {
  const container = React.useRef<HTMLDivElement>(null)
  const located = React.useMemo(() => jobs.filter((job) => job.location.latitude !== null && job.location.longitude !== null), [jobs])

  React.useEffect(() => {
    let map: LeafletMap | null = null
    let cancelled = false

    import('leaflet').then((L) => {
      if (cancelled || !container.current) return
      map = L.map(container.current, { scrollWheelZoom: false }).setView(KINSHASA, 12)
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; contributeurs <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
      }).addTo(map)

      const icon = L.divIcon({ className: 'edl-pin', html: '<span></span>', iconSize: [28, 28], iconAnchor: [14, 28], popupAnchor: [0, -26] })
      const bounds: [number, number][] = []
      for (const job of located) {
        const point: [number, number] = [job.location.latitude!, job.location.longitude!]
        bounds.push(point)
        L.marker(point, { icon }).addTo(map).bindPopup(
          `<strong>${escape(job.title)}</strong><br>${escape(job.organization.name)}<br><a href="/emplois/${encodeURIComponent(job.slug)}">Voir l’offre</a>`,
        )
      }
      if (bounds.length > 1) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 })
      else if (bounds.length === 1) map.setView(bounds[0], 15)
    })

    return () => {
      cancelled = true
      map?.remove()
    }
  }, [located])

  return (
    <div className="space-y-2">
      <div ref={container} className="h-[480px] w-full overflow-hidden rounded-xl border border-border" role="region" aria-label="Carte des offres" />
      <p className="text-xs text-muted-foreground">{located.length} offre{located.length > 1 ? 's' : ''} localisée{located.length > 1 ? 's' : ''} sur {jobs.length}. Les offres sans position n’apparaissent pas sur la carte.</p>
    </div>
  )
}
