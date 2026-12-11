import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound, redirect } from 'next/navigation'
import { ArrowLeft } from 'lucide-react'
import { QuoteForm } from '@/components/services/quote-form'
import { Alert } from '@/components/ui/alert'
import { budgetLabel, QUOTE_BLOCKED_MESSAGES } from '@/lib/services'
import { serverData } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { MissionDetail, Quote } from '@/lib/types/services'

export const metadata: Metadata = { title: 'Proposer un devis' }

export default async function QuotePage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params
  const [user, features] = await Promise.all([getCurrentUser(), getFeatures()])
  if (!user) redirect(`/connexion?redirect=${encodeURIComponent(`/services/missions/${id}/devis`)}`)
  if (!features.services) notFound()

  const mission = await serverData<MissionDetail>(`/missions/${encodeURIComponent(id)}`)
  if (!mission) notFound()

  const existing = mission.viewer?.quote
  const quote = existing ? await serverData<Quote>(`/quotes/${existing.id}`) : null
  const editable = !existing || existing.status === 'submitted'
  const blocked = existing ? null : mission.viewer?.quote_blocked ?? null

  return (
    <div className="container-site max-w-4xl py-12">
      <Link href={`/services/missions/${mission.id}`} className="inline-flex items-center gap-2 text-sm font-semibold text-primary"><ArrowLeft size={16} /> Retour à la mission</Link>
      <p className="mt-6 text-xs font-bold tracking-[.15em] text-primary">{existing ? 'MODIFIER MON DEVIS' : 'PROPOSER UN DEVIS'}</p>
      <h1 className="mt-2 text-3xl font-bold">{mission.title}</h1>
      <p className="mt-2 text-muted-foreground">{mission.reference} · {mission.client.name} · {budgetLabel(mission.budget)}</p>
      <div className="mt-8">
        {blocked ? (
          <Alert tone="info">{QUOTE_BLOCKED_MESSAGES[blocked]} {(blocked === 'not_a_provider' || blocked === 'provider_profile_missing') && <Link href="/espace/prestations/profil" className="font-semibold text-primary">Créer mon profil de prestataire</Link>}</Alert>
        ) : !editable ? (
          <Alert tone="info">Ce devis est « {existing?.status_label} » : il ne se modifie plus. <Link href="/espace/prestations/devis" className="font-semibold text-primary">Mes devis</Link></Alert>
        ) : (
          <QuoteForm mission={mission} quote={quote} aiEnabled={Boolean(features.ai_quote_assistant)} />
        )}
      </div>
    </div>
  )
}
