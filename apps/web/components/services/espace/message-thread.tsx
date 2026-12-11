'use client'

import * as React from 'react'
import { FileText, Paperclip, RefreshCw, Send, ShieldCheck, X } from 'lucide-react'
import { Avatar } from '@/components/espace/avatar'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDateTime } from '@/lib/format'
import type { Paginated } from '@/lib/types/api'
import type { ThreadMessage } from '@/lib/types/services'
import { cn } from '@/lib/utils'

/** Fil de messages entre les parties (ou d'un litige) : les événements du contrat y sont écrits par la plateforme. */
export function MessageThread({ messages: initial, loadUrl, postUrl, fileBase, disabled, placeholder = 'Écrire un message…', onSent }: {
  messages?: ThreadMessage[]
  onSent?: () => void
  loadUrl?: string
  postUrl: string
  /** Adresse des pièces jointes, sans l'identifiant du message (une chaîne : une page serveur ne peut pas passer de fonction). */
  fileBase: string
  disabled?: string | null
  placeholder?: string
}) {
  const [messages, setMessages] = React.useState<ThreadMessage[] | null>(initial ?? null)
  const [body, setBody] = React.useState('')
  const [file, setFile] = React.useState<File | null>(null)
  const [loading, setLoading] = React.useState(false)
  const input = React.useRef<HTMLInputElement>(null)
  const end = React.useRef<HTMLDivElement>(null)
  const { pending, error, run } = useAction()

  const load = React.useCallback(async () => {
    if (!loadUrl) return
    setLoading(true)
    try {
      const page = await api.get<Paginated<ThreadMessage>>(loadUrl)
      setMessages([...page.data].reverse())
    } finally {
      setLoading(false)
    }
  }, [loadUrl])

  React.useEffect(() => { if (initial) setMessages(initial) }, [initial])
  React.useEffect(() => { if (!initial) load() }, [initial, load])
  // Nouveaux messages toutes les 30 secondes tant que la page est ouverte et visible.
  React.useEffect(() => {
    if (!loadUrl) return
    const timer = window.setInterval(() => { if (document.visibilityState === 'visible') load() }, 30_000)
    return () => window.clearInterval(timer)
  }, [loadUrl, load])
  React.useEffect(() => { end.current?.scrollIntoView({ block: 'nearest' }) }, [messages])

  const send = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const data = new FormData()
      if (body.trim()) data.append('body', body.trim())
      if (file) data.append('file', file)
      await api.post(postUrl, data)
      setBody('')
      setFile(null)
      if (loadUrl) await load()
      onSent?.()
    })
  }

  return (
    <div>
      <div className="max-h-[28rem] space-y-3 overflow-y-auto rounded-lg bg-muted/40 p-3">
        {messages === null ? <p className="flex items-center gap-2 p-2 text-sm text-muted-foreground"><Spinner />Chargement…</p>
          : messages.length === 0 ? <p className="p-2 text-sm text-muted-foreground">Aucun message pour l’instant.</p>
          : messages.map((message) => message.system ? (
            <p key={message.id} className="mx-auto max-w-md rounded-full bg-card px-3 py-1.5 text-center text-xs text-muted-foreground">{message.body} · {formatDateTime(message.created_at)}</p>
          ) : (
            <div key={message.id} className={cn('flex items-end gap-2', message.mine && 'flex-row-reverse')}>
              {message.author && <Avatar name={message.author.full_name} url={message.author.avatar_url} className="size-8 rounded-full border-0 text-[11px]" />}
              <div className={cn('max-w-[80%] rounded-2xl px-3.5 py-2.5 text-sm', message.mine ? 'bg-primary text-primary-foreground' : message.mediator ? 'border border-primary/40 bg-secondary' : 'bg-card')}>
                <p className="text-xs font-semibold opacity-80">{message.mediator && <ShieldCheck size={12} className="mr-1 inline" />}{message.mediator ? 'Médiation EDL' : message.author?.full_name} · {formatDateTime(message.created_at)}</p>
                <p className="mt-1 whitespace-pre-line break-words">{message.body}</p>
                {message.file && <a href={`${fileBase}/${message.id}/file`} className="mt-1.5 inline-flex items-center gap-1.5 font-semibold underline"><FileText size={13} />{message.file.name}</a>}
              </div>
            </div>
          ))}
        <div ref={end} />
      </div>
      {disabled ? <p className="mt-3 text-sm text-muted-foreground">{disabled}</p> : (
        <form onSubmit={send} className="mt-3">
          <textarea value={body} onChange={(e) => setBody(e.target.value)} rows={2} maxLength={5000} placeholder={placeholder} aria-label="Message"
            className="w-full rounded-lg border border-border bg-background px-3 py-2.5 text-sm outline-none focus-visible:border-primary" />
          <div className="mt-2 flex flex-wrap items-center gap-2">
            <input ref={input} type="file" className="hidden" onChange={(e) => { setFile(e.target.files?.[0] ?? null); e.target.value = '' }} />
            <button type="button" onClick={() => input.current?.click()} className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary"><Paperclip size={15} />Joindre</button>
            {file && <span className="inline-flex items-center gap-1 text-sm">{file.name}<button type="button" onClick={() => setFile(null)} aria-label="Retirer le fichier"><X size={13} /></button></span>}
            {loadUrl && <button type="button" onClick={load} className="ml-auto inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-primary">{loading ? <Spinner /> : <RefreshCw size={14} />}Actualiser</button>}
            <button disabled={pending || (!body.trim() && !file)} className={cn('inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground disabled:opacity-50', !loadUrl && 'ml-auto')}>{pending ? <Spinner /> : <Send size={15} />}Envoyer</button>
          </div>
          {error && <p role="alert" className="mt-2 text-sm text-destructive">{error.field('body') ?? error.field('file') ?? error.message}</p>}
        </form>
      )}
    </div>
  )
}
