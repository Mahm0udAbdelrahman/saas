import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from 'react'
import { api, loadSession, saveSession, setUnauthorizedHandler, type Session } from './api'
import type { Role } from './types'

interface AuthContextValue {
  session: Session | null
  login: (session: Session) => void
  logout: () => Promise<void>
  can: (...roles: Role[]) => boolean
}

const AuthContext = createContext<AuthContextValue | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [session, setSession] = useState<Session | null>(loadSession)

  const login = useCallback((s: Session) => {
    saveSession(s)
    setSession(s)
  }, [])

  const clear = useCallback(() => {
    saveSession(null)
    setSession(null)
  }, [])

  const logout = useCallback(async () => {
    await api('/auth/logout', { method: 'POST' }).catch(() => {})
    clear()
  }, [clear])

  useEffect(() => setUnauthorizedHandler(clear), [clear])

  const can = useCallback((...roles: Role[]) => !!session && roles.includes(session.user.role), [session])

  return <AuthContext.Provider value={{ session, login, logout, can }}>{children}</AuthContext.Provider>
}

// eslint-disable-next-line react-refresh/only-export-components
export function useAuth() {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider')
  return ctx
}
