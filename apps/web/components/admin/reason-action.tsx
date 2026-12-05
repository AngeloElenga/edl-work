'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'

/**
 * Action d'administration motivée : le motif est obligatoire et inscrit au journal d'audit.
 * `field` permet d'envoyer le texte sous un autre nom (`note` pour une approbation).
 */
export function ReasonAction({ label, title, description, endpoint, method = 'post', field = 'reason', minLength = 10, required = true, tone = 'default', extra = {}, className = '', onDone }: {
  label: string
  title: string
  description?: string
  endpoint: string
  method?: 'post' | 'put'
  field?: string
  minLength?: number
  required?: boolean
  tone?: 'default' | 'danger'
  extra?: Record<string, unknown>
  className?: string
  onDone?: () => void
}) {
  const router = useRouter()
  const { pending, error, setError, run } = useAction()
  const [open, setOpen] = React.useState(false)
  const [text, setText] = React.useState('')

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api[method](endpoint, { ...extra, [field]: text || null })
      setOpen(false)
      setText('')
      onDone?.()
      toast.success('Action enregistrée.')
      router.refresh()
    })
  }

  const buttonClass = tone === 'danger'
    ? 'inline-flex items-center justify-center gap-2 rounded-lg border border-destructive/30 px-4 py-2.5 text-sm font-semibold text-destructive hover:bg-destructive/5'
    : 'inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:opacity-90'

  return (
    <>
      <button type="button" onClick={() => { setError(null); setOpen(true) }} className={`${buttonClass} ${className}`}>{label}</button>
      <Dialog open={open} onClose={() => setOpen(false)} title={title}>
        <form onSubmit={submit} className="space-y-4" noValidate>
          {description && <p className="text-sm leading-6 text-muted-foreground">{description}</p>}
          <Field label={required ? 'Motif (inscrit au journal)' : 'Note (facultative)'} htmlFor="reason" error={error?.field(field)} hint={required ? `${minLength} caractères au moins.` : undefined}>
            <Textarea id="reason" value={text} onChange={(e) => setText(e.target.value)} rows={4} maxLength={1000} autoFocus />
          </Field>
          {error && !error.field(field) && <Alert tone="error">{error.message}</Alert>}
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" size="xl" onClick={() => setOpen(false)}>Annuler</Button>
            <Button type="submit" size="xl" variant={tone === 'danger' ? 'destructive' : 'default'} disabled={pending || (required && text.trim().length < minLength)}>{pending && <Spinner />} Confirmer</Button>
          </div>
        </form>
      </Dialog>
    </>
  )
}
