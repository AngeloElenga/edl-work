'use client'

import * as React from 'react'

/** Compte à rebours en secondes (délai avant de pouvoir redemander un code). */
export function useCountdown(initial = 0) {
  const [seconds, setSeconds] = React.useState(initial)

  React.useEffect(() => {
    if (seconds <= 0) return
    const timer = window.setTimeout(() => setSeconds((value) => value - 1), 1000)
    return () => window.clearTimeout(timer)
  }, [seconds])

  return { seconds, start: setSeconds }
}
