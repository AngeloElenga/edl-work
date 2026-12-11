'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { CalendarDays, CheckCircle2, ChevronDown, Clock, ShieldCheck, Sparkles, Star } from 'lucide-react'
import { MatchCard } from '@/components/jobs/match-card'
import { Avatar } from '@/components/espace/avatar'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDate, formatMoney, formatRelative } from '@/lib/format'
import { QUOTE_TONES } from '@/lib/services'
import { toast } from '@/lib/toast'
import type { Contract, ManagedMission, Quote } from '@/lib/types/services'
import { cn } from '@/lib/utils'
import { Rating } from '../rating'

/** Devis reçus, comparables : prix, délai, jalons, garantie, réputation, correspondance. Le client décide. */
export function QuotesCompare({ mission, quotes }: { mission: ManagedMission; quotes: Quote[] }) {
  const [filter, setFilter] = React.useState<'all' | 'shortlisted'>('all')
  const open = quotes.filter((quote) => quote.status === 'submitted')
  const shown = filter === 'shortlisted' ? open.filter((quote) => quote.shortlisted) : quotes
  const decidable = ['open', 'closed'].includes(mission.status)
  const cheapest = open.length ? Math.min(...open.map((quote) => quote.amount)) : null
  const fastest = open.length ? Math.min(...open.map((quote) => quote.delivery_days)) : null

  if (quotes.length === 0) {
    return <p className="mt-4 text-sm text-muted-foreground">{mission.status === 'draft' ? 'Publiez la mission pour recevoir des devis.' : 'Aucun devis pour le moment. Invitez des prestataires pour en recevoir plus vite.'}</p>
  }

  return (
    <div className="mt-5">
      {open.some((quote) => quote.shortlisted) && (
        <div className="mb-4 flex gap-2">
          {(['all', 'shortlisted'] as const).map((value) => (
            <button key={value} type="button" onClick={() => setFilter(value)} className={cn('rounded-lg px-3 py-1.5 text-sm font-semibold', filter === value ? 'bg-primary text-primary-foreground' : 'border border-border hover:bg-muted')}>
              {value === 'all' ? `Tous (${quotes.length})` : `Présélection (${open.filter((q) => q.shortlisted).length})`}
            </button>
          ))}
        </div>
      )}
      <div className="space-y-4">
        {shown.map((quote) => <QuoteItem key={quote.id} quote={quote} decidable={decidable && quote.status === 'submitted'} cheapest={quote.amount === cheapest} fastest={quote.delivery_days === fastest} />)}
      </div>
    </div>
  )
}

function QuoteItem({ quote, decidable, cheapest, fastest }: { quote: Quote; decidable: boolean; cheapest: boolean; fastest: boolean }) {
  const router = useRouter()
  const [expanded, setExpanded] = React.useState(false)
  const [dialog, setDialog] = React.useState<'reject' | 'accept' | null>(null)
  const [reason, setReason] = React.useState('')
  const [agree, setAgree] = React.useState(false)
  const { pending, error, run } = useAction()
  const provider = quote.provider

  const shortlist = () => run(async () => {
    await api.post(`/quotes/${quote.id}/shortlist`, { shortlisted: !quote.shortlisted })
    toast.success(quote.shortlisted ? 'Devis retiré de la présélection.' : 'Devis présélectionné.')
    router.refresh()
  })

  const reject = () => run(async () => {
    await api.post(`/quotes/${quote.id}/reject`, { reason: reason || null })
    setDialog(null)
    toast.success('Devis écarté. Le prestataire est prévenu.')
    router.refresh()
  })

  const accept = () => run(async () => {
    const body = await api.post<{ data: Contract }>(`/quotes/${quote.id}/accept`, { accept_terms: agree })
    toast.success('Contrat signé de votre côté. Le prestataire est invité à le signer.')
    router.push(`/espace/contrats/${body.data.id}`)
    router.refresh()
  })

  return (
    <article className={cn('rounded-xl border bg-card p-5', quote.shortlisted && quote.status === 'submitted' ? 'border-primary/50' : 'border-border')}>
      <div className="flex flex-wrap items-start gap-4">
        {provider && <Avatar name={provider.full_name} url={provider.avatar_url} className="size-12 rounded-xl border-0 text-base" />}
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            {provider ? <Link href={`/services/prestataires/${provider.edl_id}`} className="font-bold hover:text-primary">{provider.full_name}</Link> : <span className="font-bold">Prestataire</span>}
            <Badge tone={QUOTE_TONES[quote.status]}>{quote.status_label}</Badge>
            {quote.shortlisted && quote.status === 'submitted' && <Badge tone="success"><Star size={11} className="mr-0.5 inline" />Présélectionné</Badge>}
            {quote.expired && <Badge tone="warning">Validité dépassée</Badge>}
            {quote.ai_assisted && <span className="inline-flex items-center gap-1 text-xs text-muted-foreground"><Sparkles size={12} />rédigé avec l’IA</span>}
          </div>
          {provider && <p className="mt-0.5 text-sm text-muted-foreground">{provider.headline}</p>}
          {provider && <div className="mt-1.5 flex flex-wrap items-center gap-3 text-sm"><Rating average={provider.rating.average} count={provider.rating.count} /><span className="text-muted-foreground">{provider.completed_contracts} mission(s) terminée(s)</span></div>}
        </div>
        <div className="text-right">
          <p className="text-2xl font-bold">{formatMoney(quote.amount, quote.currency)}</p>
          <div className="mt-1 flex flex-wrap justify-end gap-1.5">
            {cheapest && quote.status === 'submitted' && <Badge tone="success">Le moins cher</Badge>}
            {fastest && quote.status === 'submitted' && <Badge tone="primary">Le plus rapide</Badge>}
          </div>
        </div>
      </div>

      <dl className="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
        <div className="rounded-lg bg-muted/60 p-3"><dt className="flex items-center gap-1.5 text-xs text-muted-foreground"><Clock size={13} />Délai</dt><dd className="mt-0.5 font-semibold">{quote.delivery_days} jour{quote.delivery_days > 1 ? 's' : ''}</dd></div>
        <div className="rounded-lg bg-muted/60 p-3"><dt className="flex items-center gap-1.5 text-xs text-muted-foreground"><CalendarDays size={13} />Début</dt><dd className="mt-0.5 font-semibold">{quote.starts_on ? formatDate(quote.starts_on, { day: 'numeric', month: 'short' }) : 'À convenir'}</dd></div>
        <div className="rounded-lg bg-muted/60 p-3"><dt className="flex items-center gap-1.5 text-xs text-muted-foreground"><CheckCircle2 size={13} />Jalons</dt><dd className="mt-0.5 font-semibold">{quote.milestones.length}</dd></div>
        <div className="rounded-lg bg-muted/60 p-3"><dt className="flex items-center gap-1.5 text-xs text-muted-foreground"><ShieldCheck size={13} />Garantie</dt><dd className="mt-0.5 truncate font-semibold">{quote.warranty ? 'Oui' : 'Non précisée'}</dd></div>
      </dl>

      <button type="button" onClick={() => setExpanded(!expanded)} aria-expanded={expanded} className="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-primary">
        {expanded ? 'Masquer le détail' : 'Voir la démarche, les jalons et la correspondance'}<ChevronDown size={15} className={cn('transition-transform', expanded && 'rotate-180')} />
      </button>
      {expanded && (
        <div className="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-[3fr_2fr]">
          <div className="space-y-4 text-sm">
            <div><h4 className="font-bold">Démarche proposée</h4><p className="mt-1 whitespace-pre-line leading-6 text-muted-foreground">{quote.message}</p></div>
            <div>
              <h4 className="font-bold">Jalons</h4>
              <ol className="mt-2 space-y-2">
                {quote.milestones.map((m, i) => (
                  <li key={i} className="flex items-start justify-between gap-3 rounded-lg border border-border p-3">
                    <span><span className="font-semibold">{i + 1}. {m.title}</span>{m.description && <span className="block text-xs text-muted-foreground">{m.description}</span>}<span className="block text-xs text-muted-foreground">Livré au jour {m.due_in_days}</span></span>
                    <span className="shrink-0 font-semibold">{formatMoney(m.amount, quote.currency)}</span>
                  </li>
                ))}
              </ol>
            </div>
            {quote.warranty && <div><h4 className="font-bold">Garantie</h4><p className="mt-1 text-muted-foreground">{quote.warranty}</p></div>}
            {quote.conditions && <div><h4 className="font-bold">Conditions</h4><p className="mt-1 text-muted-foreground">{quote.conditions}</p></div>}
            <p className="text-xs text-muted-foreground">Envoyé {formatRelative(quote.created_at)}{quote.updated_at !== quote.created_at ? `, modifié ${formatRelative(quote.updated_at)}` : ''}{quote.valid_until ? ` · valable jusqu’au ${formatDate(quote.valid_until)}` : ''}</p>
          </div>
          {quote.match && <MatchCard match={quote.match} title="Correspondance avec la mission" note="Calcul indicatif (domaine, compétences, zone, réputation, disponibilité) : il aide à comparer, vous décidez." />}
        </div>
      )}

      {quote.decision_reason && quote.status !== 'submitted' && <p className="mt-3 text-sm text-muted-foreground">Motif : {quote.decision_reason}</p>}
      {quote.contract_id && <Link href={`/espace/contrats/${quote.contract_id}`} className="mt-4 inline-block text-sm font-semibold text-primary">Voir le contrat</Link>}

      {decidable && (
        <div className="mt-5 flex flex-wrap gap-2 border-t border-border pt-4">
          <Button size="xl" onClick={() => setDialog('accept')}>Accepter ce devis</Button>
          <Button variant="outline" size="xl" onClick={shortlist} disabled={pending}>{quote.shortlisted ? 'Retirer de la présélection' : 'Présélectionner'}</Button>
          <Button variant="ghost" size="xl" onClick={() => setDialog('reject')}>Écarter</Button>
        </div>
      )}

      <Dialog open={dialog === 'reject'} onClose={() => setDialog(null)} title="Écarter ce devis">
        <Field label="Motif (facultatif, communiqué au prestataire)" htmlFor={`reject-${quote.id}`}>
          <Textarea id={`reject-${quote.id}`} value={reason} onChange={(e) => setReason(e.target.value)} rows={3} maxLength={1000} placeholder="Ex. budget trop élevé, délai trop long…" />
        </Field>
        {error && <Alert tone="error" className="mt-3">{error.message}</Alert>}
        <div className="mt-5 flex justify-end gap-2">
          <Button variant="outline" size="xl" onClick={() => setDialog(null)}>Retour</Button>
          <Button variant="destructive" size="xl" onClick={reject} disabled={pending}>{pending && <Spinner />}Écarter</Button>
        </div>
      </Dialog>

      <Dialog open={dialog === 'accept'} onClose={() => setDialog(null)} title="Accepter ce devis et signer le contrat">
        <div className="space-y-3 text-sm leading-6">
          <p>Un contrat numérique est créé avec <strong>{provider?.full_name}</strong> : <strong>{formatMoney(quote.amount, quote.currency)}</strong>, {quote.delivery_days} jour(s), {quote.milestones.length} jalon(s).</p>
          <ul className="list-disc space-y-1 pl-5 text-muted-foreground">
            <li>Le règlement se fait directement entre vous, jalon par jalon, après validation. La plateforme n’encaisse aucune somme.</li>
            <li>Chaque livraison est validée par vous, ou vous demandez des corrections motivées.</li>
            <li>Chacun peut annuler en indiquant le motif ; les jalons validés restent dus. Un litige peut être ouvert, avec la médiation de l’équipe.</li>
            <li>Le prestataire doit signer à son tour ; l’adresse précise et vos coordonnées lui sont alors communiquées.</li>
          </ul>
          <label className="flex items-start gap-3 rounded-lg border border-border p-3">
            <input type="checkbox" checked={agree} onChange={(e) => setAgree(e.target.checked)} className="mt-1 size-4 accent-primary" />
            <span>J’ai lu ces conditions et je signe le contrat. Ma signature est horodatée.</span>
          </label>
        </div>
        {error && <Alert tone="error" className="mt-3">{error.field('accept_terms') ?? error.message}</Alert>}
        <div className="mt-5 flex justify-end gap-2">
          <Button variant="outline" size="xl" onClick={() => setDialog(null)}>Retour</Button>
          <Button size="xl" onClick={accept} disabled={pending || !agree}>{pending && <Spinner />}Signer le contrat</Button>
        </div>
      </Dialog>
    </article>
  )
}
