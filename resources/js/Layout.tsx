import { NavLink, Outlet } from 'react-router-dom'
import { useAuth } from './auth'
import { ROLE_LABELS } from './types'

export default function Layout() {
  const { session, logout, can } = useAuth()
  if (!session) return null

  return (
    <div className="app">
      <header className="topbar">
        <div>
          <strong>{session.center.name}</strong>
          <span className="muted"> · {session.user.name} ({ROLE_LABELS[session.user.role]})</span>
        </div>
        <button className="ghost" onClick={logout}>خروج</button>
      </header>
      <nav className="nav">
        <NavLink to="/students">الطلاب</NavLink>
        <NavLink to="/groups">المجموعات</NavLink>
        {can('owner') && <NavLink to="/staff">فريق العمل</NavLink>}
      </nav>
      <main>
        <Outlet />
      </main>
    </div>
  )
}
