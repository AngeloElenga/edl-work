'use client'

import * as React from 'react'
import { ReasonAction } from './reason-action'

const STAFF = [
  { value: 'admin', label: 'Administrateur', text: 'Tous les droits.' },
  { value: 'moderator', label: 'Modérateur', text: 'Offres, contenus et signalements.' },
  { value: 'verification_agent', label: 'Agent de vérification', text: 'Vérifie les organisations et les identités.' },
  { value: 'finance_agent', label: 'Agent financier', text: 'Consulte et rapproche les paiements.' },
]

export function StaffRolesEditor({ userId, current }: { userId: string; current: string[] }) {
  const [roles, setRoles] = React.useState(current.filter((role) => STAFF.some((item) => item.value === role)))
  const changed = roles.slice().sort().join() !== current.filter((role) => STAFF.some((item) => item.value === role)).sort().join()

  return (
    <div className="mt-4 space-y-3">
      {STAFF.map((role) => (
        <label key={role.value} className="flex items-start gap-3 text-sm">
          <input type="checkbox" checked={roles.includes(role.value)} onChange={(e) => setRoles(e.target.checked ? [...roles, role.value] : roles.filter((item) => item !== role.value))} className="mt-0.5 size-4 accent-primary" />
          <span><span className="font-semibold">{role.label}</span><span className="block text-xs text-muted-foreground">{role.text}</span></span>
        </label>
      ))}
      {changed && (
        <ReasonAction label="Enregistrer les rôles" title="Changer les rôles de l’équipe" description="La personne devra activer la vérification en deux étapes pour accéder à l’administration." endpoint={`/admin/users/${userId}/staff-roles`} method="put" minLength={5} extra={{ roles }} />
      )}
    </div>
  )
}
