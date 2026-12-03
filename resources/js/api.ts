import type { Center, User } from './types'

/** What we keep in localStorage after login. */
export interface Session {
  center: Center
  user: User
  token: string
}

const SESSION_KEY = 'session'

export function loadSession(): Session | null {
  const raw = localStorage.getItem(SESSION_KEY)
  return raw ? (JSON.parse(raw) as Session) : null
}

export function saveSession(session: Session | null) {
  if (session) localStorage.setItem(SESSION_KEY, JSON.stringify(session))
  else localStorage.removeItem(SESSION_KEY)
}

export class ApiError extends Error {
  status: number
  /** Laravel validation errors, field → messages. */
  errors: Record<string, string[]>

  constructor(status: number, message: string, errors: Record<string, string[]> = {}) {
    super(message)
    this.status = status
    this.errors = errors
  }

  /** First message for a field, for showing under an input. */
  field(name: string): string | undefined {
    return this.errors[name]?.[0]
  }
}

/** Called when the server says our token is no longer valid. */
let onUnauthorized: () => void = () => {}
export function setUnauthorizedHandler(fn: () => void) {
  onUnauthorized = fn
}

interface RequestOptions {
  method?: string
  body?: unknown
  /** Center id, for calls made before there is a session (login). */
  tenant?: string
}

export async function api<T>(path: string, { method = 'GET', body, tenant }: RequestOptions = {}): Promise<T> {
  const session = loadSession()
  const headers: Record<string, string> = { Accept: 'application/json' }
  const center = tenant ?? session?.center.id
  if (center) headers['X-Tenant'] = center
  if (session?.token) headers.Authorization = `Bearer ${session.token}`
  if (body !== undefined) headers['Content-Type'] = 'application/json'

  let res: Response
  try {
    res = await fetch(`/api${path}`, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) })
  } catch {
    throw new ApiError(0, 'لا يوجد اتصال بالإنترنت. حاول مرة أخرى.')
  }

  if (res.status === 204) return undefined as T
  const data = await res.json().catch(() => ({}))

  if (!res.ok) {
    if (res.status === 401 && session) onUnauthorized()
    throw new ApiError(res.status, data.message ?? 'حدث خطأ غير متوقع.', data.errors ?? {})
  }
  return data as T
}
