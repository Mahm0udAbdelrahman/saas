import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './auth'
import Layout from './Layout'
import GroupDetailPage from './pages/GroupDetailPage'
import GroupsPage from './pages/GroupsPage'
import LoginPage from './pages/LoginPage'
import StaffPage from './pages/StaffPage'
import StudentsPage from './pages/StudentsPage'

export default function App() {
  const { session, can } = useAuth()

  if (!session) return <LoginPage />

  return (
    <Routes>
      <Route element={<Layout />}>
        <Route path="/students" element={<StudentsPage />} />
        <Route path="/groups" element={<GroupsPage />} />
        <Route path="/groups/:id" element={<GroupDetailPage />} />
        {can('owner') && <Route path="/staff" element={<StaffPage />} />}
        <Route path="*" element={<Navigate to="/students" replace />} />
      </Route>
    </Routes>
  )
}
