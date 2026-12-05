'use client'

import * as React from 'react'
import { Plus, Sparkles, Trash2 } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { ManagedLesson, ManagedQuestion } from '@/lib/types/trainings'

const empty = (): ManagedQuestion => ({ prompt: '', kind: 'single', options: ['', ''], correct: [0], explanation: null, points: 1 })

/** Questions d'un quiz : édition complète puis enregistrement en une fois. L'IA peut proposer un brouillon. */
export function QuestionsEditor({ lesson, aiEnabled, onSaved }: { lesson: ManagedLesson; aiEnabled: boolean; onSaved: (lesson: ManagedLesson) => void }) {
  const [questions, setQuestions] = React.useState<ManagedQuestion[]>(lesson.questions?.length ? lesson.questions : [empty()])
  const [saved, setSaved] = React.useState(false)
  const [generated, setGenerated] = React.useState(false)
  const save = useAction()
  const ai = useAction()

  const update = (index: number, patch: Partial<ManagedQuestion>) => {
    setSaved(false)
    setQuestions((list) => list.map((question, i) => (i === index ? { ...question, ...patch } : question)))
  }

  const toggleCorrect = (index: number, option: number) => {
    const question = questions[index]
    if (question.kind === 'single') return update(index, { correct: [option] })
    const correct = question.correct.includes(option) ? question.correct.filter((i) => i !== option) : [...question.correct, option].sort()
    update(index, { correct })
  }

  const removeOption = (index: number, option: number) => {
    const question = questions[index]
    const options = question.options.filter((_, i) => i !== option)
    const correct = question.correct.filter((i) => i !== option).map((i) => (i > option ? i - 1 : i))
    update(index, { options, correct: correct.length ? correct : [0] })
  }

  const submit = () => save.run(async () => {
    const body = await api.put<{ data: ManagedLesson }>(`/manage/lessons/${lesson.id}/questions`, {
      questions: questions.map((question) => ({ ...question, prompt: question.prompt.trim(), options: question.options.map((o) => o.trim()), explanation: question.explanation?.trim() || null })),
    })
    setSaved(true)
    setGenerated(false)
    onSaved(body.data)
  })

  const generate = () => ai.run(async () => {
    const body = await api.post<{ data: { questions: ManagedQuestion[] } }>(`/manage/lessons/${lesson.id}/ai-quiz`, { count: 5 })
    if (body.data.questions.length) {
      setQuestions((list) => [...list.filter((question) => question.prompt.trim()), ...body.data.questions])
      setGenerated(true)
      setSaved(false)
    }
  })

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h3 className="font-bold">Questions ({questions.length})</h3>
        {aiEnabled && (
          <Button variant="outline" size="sm" onClick={generate} disabled={ai.pending}>{ai.pending ? <Spinner /> : <Sparkles className="size-4" aria-hidden />}Proposer des questions avec l’IA</Button>
        )}
      </div>
      {ai.error && <Alert tone="error">{ai.error.message}</Alert>}
      {generated && <Alert tone="info">Questions proposées par l’IA à partir de vos leçons texte : relisez et corrigez chaque question et sa bonne réponse avant d’enregistrer.</Alert>}

      {questions.map((question, index) => (
        <fieldset key={index} className="rounded-xl border border-border p-4">
          <legend className="px-1 text-sm font-bold">Question {index + 1}</legend>
          <div className="space-y-3">
            <Textarea value={question.prompt} onChange={(e) => update(index, { prompt: e.target.value })} rows={2} placeholder="Intitulé de la question" aria-label={`Intitulé de la question ${index + 1}`} />
            <div className="flex flex-wrap gap-2">
              <Select value={question.kind} onChange={(e) => update(index, { kind: e.target.value as 'single' | 'multiple', correct: question.correct.slice(0, e.target.value === 'single' ? 1 : undefined) })} className="h-10 w-auto" aria-label="Type de question">
                <option value="single">Une seule bonne réponse</option>
                <option value="multiple">Plusieurs bonnes réponses</option>
              </Select>
              <Select value={String(question.points)} onChange={(e) => update(index, { points: Number(e.target.value) })} className="h-10 w-auto" aria-label="Points">
                {[1, 2, 3, 4, 5].map((n) => <option key={n} value={n}>{n} point{n > 1 ? 's' : ''}</option>)}
              </Select>
            </div>
            <p className="text-xs text-muted-foreground">Cochez la ou les bonnes réponses.</p>
            {question.options.map((option, optionIndex) => (
              <div key={optionIndex} className="flex items-center gap-2">
                <input
                  type={question.kind === 'single' ? 'radio' : 'checkbox'}
                  name={`correct-${index}`}
                  checked={question.correct.includes(optionIndex)}
                  onChange={() => toggleCorrect(index, optionIndex)}
                  className="size-4 shrink-0 accent-primary"
                  aria-label={`Choix ${optionIndex + 1} correct`}
                />
                <Input value={option} onChange={(e) => update(index, { options: question.options.map((o, i) => (i === optionIndex ? e.target.value : o)) })} className="h-10" placeholder={`Choix ${optionIndex + 1}`} aria-label={`Choix ${optionIndex + 1}`} maxLength={500} />
                {question.options.length > 2 && <button type="button" onClick={() => removeOption(index, optionIndex)} aria-label="Retirer ce choix" className="rounded p-1.5 text-muted-foreground hover:bg-muted"><Trash2 size={15} /></button>}
              </div>
            ))}
            {question.options.length < 10 && <button type="button" onClick={() => update(index, { options: [...question.options, ''] })} className="text-sm font-semibold text-primary">+ Ajouter un choix</button>}
            <Input value={question.explanation ?? ''} onChange={(e) => update(index, { explanation: e.target.value })} className="h-10" placeholder="Explication affichée après la réponse (facultatif)" aria-label="Explication" maxLength={2000} />
            {questions.length > 1 && <button type="button" onClick={() => setQuestions(questions.filter((_, i) => i !== index))} className="text-sm font-semibold text-destructive">Supprimer la question</button>}
          </div>
        </fieldset>
      ))}

      <div className="flex flex-wrap gap-2">
        <Button variant="outline" size="xl" onClick={() => setQuestions([...questions, empty()])}><Plus className="size-4" aria-hidden />Ajouter une question</Button>
        <Button size="xl" onClick={submit} disabled={save.pending}>{save.pending && <Spinner />} Enregistrer les questions</Button>
      </div>
      {save.error && <Alert tone="error">{Object.keys(save.error.errors).length ? Object.values(save.error.errors)[0][0] : save.error.message}</Alert>}
      {saved && <Alert tone="success">Questions enregistrées.</Alert>}
    </div>
  )
}
