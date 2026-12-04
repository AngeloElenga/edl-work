'use client'

import * as React from 'react'
import { LogOut } from 'lucide-react'
import { useSession } from '@/components/providers/session-provider'

export function LogoutButton({ className = '' }: { className?: string }) {
  const { logout } = useSession()
  const [pending, setPending] = React.useState(false)

  return (
    <button type="button" disabled={pending} onClick={async () => { setPending(true); await logout() }}
      className={`flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-destructive transition-colors hover:bg-destructive/5 disabled:opacity-60 ${className}`}>
      <LogOut size={18} />{pending ? 'Déconnexion…' : 'Se déconnecter'}
    </button>
  )
}
