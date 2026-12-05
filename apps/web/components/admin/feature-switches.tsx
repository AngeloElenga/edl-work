'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { UserPlus, X } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Input, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDate } from '@/lib/format'
import type { FeatureSwitch } from '@/lib/types/admin'
import { cn } from '@/lib/utils'
import { toast } from '@/lib/toast'

const MODES = [
  { value: 'off', label: 'Coupée' },
  { value: 'pilot', label: 'Pilote' },
  { value: 'on', label: 'Ouverte' },
] as const

/** Interrupteurs : coupé, ouvert à quelques comptes pilotes, ou ouvert à tous. Chaque changement est motivé. */
export function FeatureSwitches({ switches }: { switches: FeatureSwitch[] }) {
  const router = useRouter()
  const change = useAction()
  const pilot = useAction()
  const [target, setTarget] = React.useState<{ feature: FeatureSwitch; mode: FeatureSwitch['mode'] } | null>(null)
  const [reason, setReason] = React.useState('')
  const [pilotOf, setPilotOf] = React.useState<FeatureSwitch | null>(null)
  const [accounts, setAccounts] = React.useState<{ edl_id: string; full_name: string }[]>([])
  const [edlId, setEdlId] = React.useState('')

  const modules = Array.from(new Set(switches.map((item) => item.module)))

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    change.run(async () => {
      await api.put(`/admin/features/${target!.feature.key}`, { mode: target!.mode, reason })
      setTarget(null)
      setReason('')
      toast.success('Interrupteur mis à jour.')
      router.refresh()
    })
  }

  const openPilot = async (feature: FeatureSwitch) => {
    setPilotOf(feature)
    setAccounts([])
    pilot.setError(null)
    const body = await api.get<{ data: { edl_id: string; full_name: string }[] }>(`/admin/features/${feature.key}/pilot`).catch(() => null)
    setAccounts(body?.data ?? [])
  }

  const addPilot = (event: React.FormEvent) => {
    event.preventDefault()
    pilot.run(async () => {
      await api.post(`/admin/features/${pilotOf!.key}/pilot`, { edl_id: edlId.trim().toUpperCase() })
      setEdlId('')
      await openPilot(pilotOf!)
      toast.success('Compte pilote ajouté.')
      router.refresh()
    })
  }

  const removePilot = (id: string) => pilot.run(async () => {
    await api.delete(`/admin/features/${pilotOf!.key}/pilot/${id}`)
    setAccounts(accounts.filter((item) => item.edl_id !== id))
    toast.success('Compte pilote retiré.')
    router.refresh()
  })

  return (
    <>
      <div className="flex flex-col gap-5">
        {modules.map((module) => (
          <section key={module} className="rounded-xl border border-border bg-card">
            <h2 className="border-b border-border px-5 py-3 text-sm font-bold uppercase tracking-wider text-muted-foreground">{module}</h2>
            <ul className="divide-y divide-border">
              {switches.filter((item) => item.module === module).map((feature) => (
                <li key={feature.key} className="flex flex-wrap items-center gap-3 px-5 py-3">
                  <div className="min-w-0 flex-1">
                    <p className="text-sm font-semibold">{feature.label}</p>
                    <p className="text-xs text-muted-foreground"><span className="font-mono">{feature.key}</span>{feature.updated_at && ` · modifié le ${formatDate(feature.updated_at)}`}</p>
                  </div>
                  {feature.mode === 'pilot' && <button type="button" onClick={() => openPilot(feature)} className="text-xs font-semibold text-primary">{feature.pilot_accounts} compte{feature.pilot_accounts > 1 ? 's' : ''} pilote{feature.pilot_accounts > 1 ? 's' : ''}</button>}
                  <div className="flex rounded-lg bg-muted p-1" role="radiogroup" aria-label={feature.label}>
                    {MODES.map((mode) => (
                      <button key={mode.value} type="button" role="radio" aria-checked={feature.mode === mode.value}
                        onClick={() => { if (feature.mode !== mode.value) { change.setError(null); setReason(''); setTarget({ feature, mode: mode.value }) } }}
                        className={cn('rounded-md px-2.5 py-1 text-xs font-semibold text-muted-foreground', feature.mode === mode.value && (mode.value === 'off' ? 'bg-card text-destructive shadow-sm' : 'bg-card text-primary shadow-sm'))}>
                        {mode.label}
                      </button>
                    ))}
                  </div>
                </li>
              ))}
            </ul>
          </section>
        ))}
      </div>

      <Dialog open={target !== null} onClose={() => setTarget(null)} title={target ? `${target.feature.label} : ${MODES.find((mode) => mode.value === target.mode)?.label.toLowerCase()}` : ''}>
        <form onSubmit={submit} className="space-y-4" noValidate>
          <Field label="Motif (inscrit au journal)" htmlFor="reason" error={change.error?.field('reason')}><Textarea id="reason" value={reason} onChange={(e) => setReason(e.target.value)} rows={3} maxLength={500} autoFocus /></Field>
          {change.error && !change.error.field('reason') && <Alert tone="error">{change.error.message}</Alert>}
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" size="xl" onClick={() => setTarget(null)}>Annuler</Button>
            <Button type="submit" size="xl" disabled={change.pending || reason.trim().length < 5}>{change.pending && <Spinner />} Confirmer</Button>
          </div>
        </form>
      </Dialog>

      <Dialog open={pilotOf !== null} onClose={() => setPilotOf(null)} title={`Comptes pilotes · ${pilotOf?.label ?? ''}`}>
        <form onSubmit={addPilot} className="flex gap-2" noValidate>
          <Input value={edlId} onChange={(e) => setEdlId(e.target.value)} placeholder="EDL-XXXX-XXXX" aria-label="Identifiant" className="font-mono" />
          <Button type="submit" size="xl" disabled={pilot.pending || !edlId}><UserPlus size={16} /></Button>
        </form>
        {pilot.error && <Alert tone="error" className="mt-3">{pilot.error.field('edl_id') ?? pilot.error.message}</Alert>}
        <ul className="mt-4 divide-y divide-border text-sm">
          {accounts.length === 0 && <li className="py-2 text-muted-foreground">Aucun compte pilote.</li>}
          {accounts.map((account) => (
            <li key={account.edl_id} className="flex items-center gap-2 py-2">
              <span className="flex-1">{account.full_name} <span className="font-mono text-xs text-muted-foreground">{account.edl_id}</span></span>
              <button type="button" onClick={() => removePilot(account.edl_id)} aria-label="Retirer" className="rounded-lg p-1.5 text-muted-foreground hover:text-destructive"><X size={15} /></button>
            </li>
          ))}
        </ul>
      </Dialog>
    </>
  )
}
