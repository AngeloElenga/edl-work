'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Plus, Sparkles, Trash2 } from 'lucide-react'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatMoney } from '@/lib/format'
import { milestonesTotal } from '@/lib/services'
import { toast } from '@/lib/toast'
import type { Currency, MissionDetail, Quote } from '@/lib/types/services'

type MilestoneRow = { title: string; description: string; amount: string; due_in_days: string }

const emptyRow = (): MilestoneRow => ({ title: '', description: '', amount: '', due_in_days: '' })

/** Devis du prestataire : prix, délai, démarche, jalons (dont la somme fait le prix), garantie, conditions. */
export function QuoteForm({ mission, quote, aiEnabled }: { mission: MissionDetail; quote: Quote | null; aiEnabled: boolean }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const ai = useAction()
  const [form, setForm] = React.useState({
    amount: quote?.amount.toString() ?? '',
    currency: (quote?.currency ?? mission.budget.currency) as Currency,
    delivery_days: quote?.delivery_days.toString() ?? '',
    starts_on: quote?.starts_on ?? '',
    message: quote?.message ?? '',
    warranty: quote?.warranty ?? '',
    conditions: quote?.conditions ?? '',
    valid_until: quote?.valid_until ?? '',
  })
  const [split, setSplit] = React.useState((quote?.milestones.length ?? 0) > 1)
  const [rows, setRows] = React.useState<MilestoneRow[]>(
    quote && quote.milestones.length > 1
      ? quote.milestones.map((m) => ({ title: m.title, description: m.description ?? '', amount: String(m.amount), due_in_days: String(m.due_in_days) }))
      : [emptyRow(), emptyRow()],
  )
  const [aiNotes, setAiNotes] = React.useState('')
  const [aiUsed, setAiUsed] = React.useState(quote?.ai_assisted ?? false)

  const set = (key: keyof typeof form) => (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) => setForm((current) => ({ ...current, [key]: event.target.value }))
  const setRow = (index: number, key: keyof MilestoneRow, value: string) => setRows((current) => current.map((row, i) => (i === index ? { ...row, [key]: value } : row)))
  const err = (name: string) => error?.field(name)
  const total = milestonesTotal(rows)
  const amount = Number(form.amount) || 0

  const draft = () => ai.run(async () => {
    const body = await api.post<{ data: { message: string; milestones: { title: string; description: string | null; amount: number; due_in_days: number }[]; warranty: string | null } }>(`/missions/${mission.id}/ai-quote`, {
      notes: aiNotes || null,
      amount: amount || null,
      delivery_days: Number(form.delivery_days) || null,
    })
    setForm((current) => ({ ...current, message: body.data.message || current.message, warranty: body.data.warranty ?? current.warranty }))
    if (body.data.milestones.length > 1) {
      setSplit(true)
      setRows(body.data.milestones.map((m) => ({ title: m.title, description: m.description ?? '', amount: m.amount ? String(m.amount) : '', due_in_days: String(m.due_in_days) })))
    }
    setAiUsed(true)
    toast.info('Proposition insérée : relisez la démarche, les montants et les délais avant d’envoyer.')
  })

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const payload = {
        amount: amount || null,
        currency: form.currency,
        delivery_days: Number(form.delivery_days) || null,
        starts_on: form.starts_on || null,
        message: form.message,
        milestones: split ? rows.map((row) => ({ title: row.title, description: row.description || null, amount: Number(row.amount) || 0, due_in_days: Number(row.due_in_days) || null })) : [],
        warranty: form.warranty || null,
        conditions: form.conditions || null,
        valid_until: form.valid_until || null,
        ai_assisted: aiUsed,
      }
      if (quote) await api.put(`/quotes/${quote.id}`, payload)
      else await api.post(`/missions/${mission.id}/quotes`, payload)
      toast.success(quote ? 'Devis mis à jour. Le client voit la nouvelle version.' : 'Devis envoyé au client. Vous serez prévenu de sa décision.')
      router.push('/espace/prestations/devis')
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      {aiEnabled && (
        <section className="rounded-xl border border-primary/30 bg-secondary p-5 sm:p-6">
          <h2 className="flex items-center gap-2 text-lg font-bold"><Sparkles size={18} className="text-primary" />Rédiger avec l’assistant</h2>
          <p className="mt-1 text-sm text-muted-foreground">Indiquez votre prix et votre délai ci-dessous, et quelques notes (matériel, méthode). L’assistant propose une démarche et des jalons ; vous relisez et ajustez tout.</p>
          <Textarea value={aiNotes} onChange={(e) => setAiNotes(e.target.value)} rows={3} maxLength={2000} className="mt-3 bg-card" placeholder="Ex. Matériel fourni par moi, visite préalable gratuite, équipe de deux personnes…" aria-label="Notes pour l’assistant" />
          {ai.error && <Alert tone="error" className="mt-3">{ai.error.message}</Alert>}
          <button type="button" onClick={draft} disabled={ai.pending} className="mt-3 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50">
            {ai.pending ? <Spinner /> : <Sparkles size={16} />} Proposer une démarche
          </button>
        </section>
      )}

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Prix et délai</h2>
        <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
          <Field label="Prix total" htmlFor="amount" error={err('amount')}>
            <Input {...fieldProps('amount', err('amount'))} type="number" min={1} value={form.amount} onChange={set('amount')} required />
          </Field>
          <Field label="Devise" htmlFor="currency" error={err('currency')}>
            <Select {...fieldProps('currency', err('currency'))} value={form.currency} onChange={set('currency')}>
              <option value="USD">USD</option>
              <option value="CDF">CDF</option>
            </Select>
          </Field>
          <Field label="Délai de réalisation (jours)" htmlFor="delivery_days" error={err('delivery_days')}>
            <Input {...fieldProps('delivery_days', err('delivery_days'))} type="number" min={1} max={730} value={form.delivery_days} onChange={set('delivery_days')} required />
          </Field>
          <Field label="Début possible" htmlFor="starts_on" error={err('starts_on')}>
            <Input {...fieldProps('starts_on', err('starts_on'))} type="date" value={form.starts_on} onChange={set('starts_on')} />
          </Field>
          <Field label="Devis valable jusqu’au" htmlFor="valid_until" error={err('valid_until')}>
            <Input {...fieldProps('valid_until', err('valid_until'))} type="date" value={form.valid_until} onChange={set('valid_until')} />
          </Field>
        </div>
        <p className="mt-3 text-xs text-muted-foreground">Budget du client : {mission.budget.type_label.toLowerCase()}{mission.budget.max || mission.budget.min ? ` jusqu’à ${formatMoney((mission.budget.max ?? mission.budget.min)!, mission.budget.currency)}` : ''}.</p>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Votre démarche</h2>
        <Field label="Comment vous réaliserez la mission" htmlFor="message" error={err('message')} hint="Étapes, matériel, équipe, ce qui est compris et ce qui ne l’est pas. 30 caractères au moins." className="mt-4">
          <Textarea {...fieldProps('message', err('message'))} value={form.message} onChange={set('message')} rows={7} maxLength={5000} required />
        </Field>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Jalons et règlement</h2>
        <p className="mt-1 text-sm text-muted-foreground">Chaque jalon est livré, validé par le client puis réglé directement entre vous. Sans découpage, la mission est un seul jalon.</p>
        <label className="mt-4 flex items-center gap-3 text-sm">
          <input type="checkbox" checked={split} onChange={(e) => setSplit(e.target.checked)} className="size-4 accent-primary" />
          Découper la mission en plusieurs jalons (paiements par étape)
        </label>
        {err('milestones') && <p role="alert" className="mt-2 text-sm text-destructive">{err('milestones')}</p>}
        {split && (
          <div className="mt-4 space-y-3">
            {rows.map((row, index) => (
              <div key={index} className="rounded-lg border border-border p-4">
                <div className="flex items-center justify-between gap-2">
                  <p className="text-sm font-bold">Jalon {index + 1}</p>
                  {rows.length > 2 && <button type="button" onClick={() => setRows(rows.filter((_, i) => i !== index))} aria-label={`Retirer le jalon ${index + 1}`} className="rounded-lg p-1.5 text-muted-foreground hover:text-destructive"><Trash2 size={16} /></button>}
                </div>
                <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-[2fr_1fr_1fr]">
                  <Field label="Intitulé" htmlFor={`m-${index}-title`} error={err(`milestones.${index}.title`)}><Input id={`m-${index}-title`} value={row.title} onChange={(e) => setRow(index, 'title', e.target.value)} maxLength={150} /></Field>
                  <Field label="Montant" htmlFor={`m-${index}-amount`} error={err(`milestones.${index}.amount`)}><Input id={`m-${index}-amount`} type="number" min={1} value={row.amount} onChange={(e) => setRow(index, 'amount', e.target.value)} /></Field>
                  <Field label="Livré au jour" htmlFor={`m-${index}-due`} error={err(`milestones.${index}.due_in_days`)} hint="après le début"><Input id={`m-${index}-due`} type="number" min={1} value={row.due_in_days} onChange={(e) => setRow(index, 'due_in_days', e.target.value)} /></Field>
                </div>
                <Field label="Contenu (facultatif)" htmlFor={`m-${index}-desc`} className="mt-3"><Input id={`m-${index}-desc`} value={row.description} onChange={(e) => setRow(index, 'description', e.target.value)} maxLength={1000} /></Field>
              </div>
            ))}
            <div className="flex flex-wrap items-center justify-between gap-3">
              {rows.length < 10 && <button type="button" onClick={() => setRows([...rows, emptyRow()])} className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary"><Plus size={15} />Ajouter un jalon</button>}
              <p className={total === amount ? 'text-sm font-semibold text-emerald-700 dark:text-emerald-400' : 'text-sm font-semibold text-destructive'}>
                Total des jalons : {formatMoney(total, form.currency)} {amount > 0 && total !== amount && `(le prix est ${formatMoney(amount, form.currency)})`}
              </p>
            </div>
          </div>
        )}
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Garantie et conditions</h2>
        <div className="mt-4 grid grid-cols-1 gap-4">
          <Field label="Garantie (facultatif)" htmlFor="warranty" error={err('warranty')} hint="Ex. six mois sur la main-d’œuvre."><Textarea {...fieldProps('warranty', err('warranty'))} value={form.warranty} onChange={set('warranty')} rows={2} maxLength={2000} /></Field>
          <Field label="Conditions (facultatif)" htmlFor="conditions" error={err('conditions')} hint="Ex. matériel à la charge du client, accès au site entre 8 h et 17 h."><Textarea {...fieldProps('conditions', err('conditions'))} value={form.conditions} onChange={set('conditions')} rows={2} maxLength={2000} /></Field>
        </div>
      </section>

      {error && Object.keys(error.errors).length === 0 && <Alert tone="error">{error.message}</Alert>}
      <div className="flex flex-wrap items-center gap-3">
        <button className={primaryButton} disabled={pending}>{pending && <Spinner />}{quote ? 'Mettre à jour le devis' : 'Envoyer le devis'}</button>
        <p className="text-xs text-muted-foreground">Si le client accepte, ce devis devient un contrat que vous relirez et signerez.</p>
      </div>
    </form>
  )
}
