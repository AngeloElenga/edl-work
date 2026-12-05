'use client'

import * as React from 'react'
import { Sparkles } from 'lucide-react'
import { useSession } from '@/components/providers/session-provider'
import { Alert } from '@/components/ui/alert'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'

type Summary = { summary: string; strengths: string[]; to_check: string[] }

/** Résumé d'une candidature par l'IA : une aide à la lecture, jamais une décision. */
export function ApplicationSummary({ applicationId }: { applicationId: string }) {
  const { enabled } = useSession()
  const { pending, error, run } = useAction()
  const [summary, setSummary] = React.useState<Summary | null>(null)
  if (!enabled('ai_application_summary')) return null

  const generate = () => run(async () => {
    const body = await api.post<{ data: Summary }>(`/manage/applications/${applicationId}/ai-summary`)
    setSummary(body.data)
  })

  return (
    <section className="rounded-xl border border-primary/30 bg-secondary p-5">
      <h2 className="flex items-center gap-2 font-bold"><Sparkles size={17} className="text-primary" />Résumé par l’assistant</h2>
      {summary ? (
        <div className="mt-3 space-y-3 text-sm">
          <p className="leading-6">{summary.summary}</p>
          {summary.strengths.length > 0 && <div><p className="font-semibold">Points forts au regard de l’offre</p><ul className="mt-1 list-disc space-y-1 pl-5 text-muted-foreground">{summary.strengths.map((item) => <li key={item}>{item}</li>)}</ul></div>}
          {summary.to_check.length > 0 && <div><p className="font-semibold">À vérifier en entretien</p><ul className="mt-1 list-disc space-y-1 pl-5 text-muted-foreground">{summary.to_check.map((item) => <li key={item}>{item}</li>)}</ul></div>}
          <p className="text-xs text-muted-foreground">Généré par l’IA à partir de la candidature, sans le nom ni les coordonnées du candidat. Il ne remplace pas votre lecture.</p>
        </div>
      ) : (
        <>
          <p className="mt-1 text-sm text-muted-foreground">Une synthèse rapide de la candidature au regard de l’offre.</p>
          {error && <Alert tone={error.code === 'consent_required' ? 'info' : 'error'} className="mt-3">{error.message}</Alert>}
          <button type="button" onClick={generate} disabled={pending} className="mt-3 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-60">{pending ? <Spinner /> : <Sparkles size={16} />} Résumer la candidature</button>
        </>
      )}
    </section>
  )
}
