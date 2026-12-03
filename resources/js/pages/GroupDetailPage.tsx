import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { api } from '../api'
import { useAuth } from '../auth'
import type { Group } from '../types'
import { ErrorBox } from '../ui'
import { scheduleText } from './GroupsPage'

export default function GroupDetailPage() {
  const { id } = useParams()
  const { can } = useAuth()
  const queryClient = useQueryClient()
  const group = useQuery({ queryKey: ['groups', id], queryFn: () => api<Group>(`/groups/${id}`) })

  const remove = useMutation({
    mutationFn: (studentId: number) => api(`/groups/${id}/students/${studentId}`, { method: 'DELETE' }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['groups'] }),
  })

  if (group.isLoading) return <p className="muted">جاري التحميل...</p>
  if (group.error || !group.data) return <ErrorBox error={group.error} />
  const g = group.data

  return (
    <section>
      <Link to="/groups" className="muted">→ كل المجموعات</Link>
      <div className="page-head">
        <h1>{g.name}</h1>
      </div>
      <p className="muted">{g.grade} {g.teacher && `· ${g.teacher.name}`} · {scheduleText(g.schedule)} · {Number(g.monthly_fee)} جنيه/شهر</p>
      <ErrorBox error={remove.error} />
      <table>
        <thead><tr><th>الكود</th><th>الاسم</th><th>موبايل ولي الأمر</th>{can('owner', 'assistant') && <th></th>}</tr></thead>
        <tbody>
          {g.students?.map((s) => (
            <tr key={s.id}>
              <td><code>{s.code}</code></td>
              <td>{s.name}</td>
              <td dir="ltr">{s.parent_phone}</td>
              {can('owner', 'assistant') && (
                <td><button className="ghost danger" onClick={() => confirm(`إخراج ${s.name} من المجموعة؟`) && remove.mutate(s.id)}>إخراج</button></td>
              )}
            </tr>
          ))}
          {g.students?.length === 0 && <tr><td colSpan={4} className="empty">لا يوجد طلاب في المجموعة</td></tr>}
        </tbody>
      </table>
    </section>
  )
}
