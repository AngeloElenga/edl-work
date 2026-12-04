export type AppNotification = {
  id: string
  category: string | null
  title: string
  body: string
  link: string | null
  meta: Record<string, unknown>
  read: boolean
  created_at: string | null
}
