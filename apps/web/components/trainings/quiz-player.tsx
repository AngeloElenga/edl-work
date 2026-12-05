'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { CheckCircle2, XCircle } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { Lesson } from '@/lib/types/trainings'

type Result = {
  score: number
  passed: boolean
  required: number
  attempts: number
  attempts_left: number | null
  corrections: { question_id: number; correct: boolean; answer: number[]; explanation: string | null }[] | null
  enrollment_status: string
  certificate: { code: string } | null
}

/**
 * Quiz ou examen : corrigé par le serveur. En mode aperçu (sans inscription), les réponses ne sont pas envoyées.
 */
export function QuizPlayer({ lesson, enrollmentId }: { lesson: Lesson; enrollmentId: string | null }) {
  const router = useRouter()
  const [answers, setAnswers] = React.useState<Record<number, number[]>>({})
  const [result, setResult] = React.useState<Result | null>(null)
  const { pending, error, run } = useAction()

  const exhausted = lesson.max_attempts !== null && (lesson.progress?.attempts ?? 0) >= lesson.max_attempts && !result
  const left = result ? result.attempts_left : lesson.max_attempts !== null ? lesson.max_attempts - (lesson.progress?.attempts ?? 0) : null
  const corrections = new Map((result?.corrections ?? []).map((item) => [item.question_id, item]))

  const choose = (questionId: number, index: number, multiple: boolean) => {
    if (result) return
    setAnswers((current) => {
      const chosen = current[questionId] ?? []
      const next = multiple ? (chosen.includes(index) ? chosen.filter((i) => i !== index) : [...chosen, index]) : [index]
      return { ...current, [questionId]: next }
    })
  }

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    if (!enrollmentId) return
    run(async () => {
      const body = await api.post<{ data: Result }>(`/me/enrollments/${enrollmentId}/lessons/${lesson.id}/attempts`, { answers })
      setResult(body.data)
      router.refresh()
    })
  }

  const retry = () => { setResult(null); setAnswers({}) }
  const answered = lesson.questions.every((question) => (answers[question.id] ?? []).length > 0)

  return (
    <form onSubmit={submit} className="space-y-5">
      <p className="text-sm text-muted-foreground">
        Note minimale : {lesson.pass_score ?? '—'} %.
        {lesson.progress?.best_score !== null && lesson.progress?.best_score !== undefined && ` Votre meilleure note : ${lesson.progress.best_score} %.`}
        {left !== null && ` Tentatives restantes : ${left}.`}
        {lesson.is_final_exam && ' Examen final : les corrections ne sont pas affichées.'}
      </p>

      {lesson.questions.map((question, number) => {
        const correction = corrections.get(question.id)
        const multiple = question.kind === 'multiple'
        return (
          <fieldset key={question.id} className={`rounded-xl border p-5 ${correction ? (correction.correct ? 'border-emerald-600/40' : 'border-destructive/40') : 'border-border'}`}>
            <legend className="px-1 text-sm font-bold">Question {number + 1}{question.points > 1 ? ` · ${question.points} points` : ''}</legend>
            <p className="whitespace-pre-line font-medium">{question.prompt}</p>
            {multiple && <p className="mt-1 text-xs text-muted-foreground">Plusieurs réponses possibles.</p>}
            <div className="mt-3 space-y-2">
              {question.options.map((option, index) => {
                const chosen = (answers[question.id] ?? []).includes(index)
                const right = correction?.answer.includes(index)
                return (
                  <label key={index} className={`flex cursor-pointer items-start gap-3 rounded-lg border px-3 py-2.5 text-sm ${chosen ? 'border-primary bg-secondary' : 'border-border hover:bg-muted'} ${correction && right ? 'ring-2 ring-emerald-600/40' : ''}`}>
                    <input
                      type={multiple ? 'checkbox' : 'radio'}
                      name={`q-${question.id}`}
                      checked={chosen}
                      onChange={() => choose(question.id, index, multiple)}
                      disabled={Boolean(result) || exhausted}
                      className="mt-0.5 size-4 accent-primary"
                    />
                    <span>{option}</span>
                  </label>
                )
              })}
            </div>
            {correction && (
              <p className={`mt-3 flex items-start gap-2 text-sm ${correction.correct ? 'text-emerald-700 dark:text-emerald-300' : 'text-destructive'}`}>
                {correction.correct ? <CheckCircle2 size={16} className="mt-0.5 shrink-0" /> : <XCircle size={16} className="mt-0.5 shrink-0" />}
                <span>{correction.correct ? 'Bonne réponse.' : 'Réponse inexacte.'}{correction.explanation && ` ${correction.explanation}`}</span>
              </p>
            )}
          </fieldset>
        )
      })}

      {error && <Alert tone="error">{error.message}</Alert>}

      {result ? (
        <div className="space-y-3">
          <Alert tone={result.passed ? 'success' : 'error'}>
            Note : <strong>{result.score} %</strong> — {result.passed ? 'quiz réussi.' : `il faut ${result.required} % pour réussir.`}
            {result.certificate && ' Votre attestation est délivrée : retrouvez-la dans « Mes attestations ».'}
          </Alert>
          {!result.passed && (result.attempts_left ?? 1) > 0 && <Button type="button" variant="outline" size="xl" onClick={retry}>Réessayer</Button>}
        </div>
      ) : enrollmentId ? (
        exhausted
          ? <Alert tone="info">Vous avez utilisé toutes vos tentatives pour ce quiz.</Alert>
          : <Button type="submit" size="xl" disabled={pending || !answered}>{pending && <Spinner />} Valider mes réponses</Button>
      ) : (
        <Alert tone="info">Aperçu : inscrivez-vous pour répondre et obtenir votre note.</Alert>
      )}
    </form>
  )
}
