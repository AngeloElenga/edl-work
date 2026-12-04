/** Réponse réussie de l'API : `{ data, message?, meta? }`. */
export type ApiSuccess<T> = { data: T; message?: string; meta?: Record<string, unknown> }

/** Liste paginée renvoyée par Laravel. */
export type Paginated<T> = {
  data: T[]
  links?: Record<string, string | null>
  meta: { current_page: number; last_page: number; per_page?: number; total: number; unread?: number }
}

/** Erreur de l'API : le frontend se base sur `code`, jamais sur `message`. */
export type ApiErrorBody = { message?: string; code?: string; errors?: Record<string, string[]> }
