'use client'

/**
 * Messages éphémères affichés en haut de l'écran après une action (enregistrement, envoi…).
 * L'utilisateur les voit même quand le bouton est en bas d'un long formulaire.
 *
 *   toast.success('Profil enregistré.')
 */
export type ToastTone = 'success' | 'error' | 'info'
export type ToastItem = { id: number; tone: ToastTone; message: string }

let items: ToastItem[] = []
// Côté serveur, toujours la même liste vide : React exige une valeur stable.
const NONE: ToastItem[] = []
let counter = 0
const listeners = new Set<() => void>()
const emit = () => listeners.forEach((listener) => listener())

export function dismissToast(id: number) {
  items = items.filter((item) => item.id !== id)
  emit()
}

function show(tone: ToastTone, message: string, duration = tone === 'error' ? 6000 : 4000) {
  const id = ++counter
  // Le même message n'est pas empilé deux fois ; trois messages au plus à l'écran.
  items = [...items.filter((item) => item.message !== message), { id, tone, message }].slice(-3)
  emit()
  if (typeof window !== 'undefined') window.setTimeout(() => dismissToast(id), duration)
  return id
}

export const toast = {
  success: (message: string) => show('success', message),
  error: (message: string) => show('error', message),
  info: (message: string) => show('info', message),
}

export const toastStore = {
  subscribe(listener: () => void) {
    listeners.add(listener)
    return () => { listeners.delete(listener) }
  },
  snapshot: () => items,
  server: (): ToastItem[] => NONE,
}
