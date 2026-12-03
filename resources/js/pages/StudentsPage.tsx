import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth'
import type { Group, Paginated, Student } from '../types'
import { ErrorBox, Field, fieldError, Modal } from '../ui'

export default function StudentsPage() {
  const { can } = useAuth()
  const [q, setQ] = useState('')
  const [groupId, setGroupId] = useState('')
  const [adding, setAdding] = useState(false)

  const params = new URLSearchParams()
  if (q) params.set('q', q)
  if (groupId) params.set('group_id', groupId)

  const students = useQuery({
    queryKey: ['students', q, groupId],
    queryFn: () => api<Paginated<Student>>(`/students?${params}`),
  })
  const groups = useQuery({ queryKey: ['groups'], queryFn: () => api<Group[]>('/groups') })

  return (
    <section>
      <div className="page-head">
        <h1>الطلاب {students.data && <span className="muted">({students.data.total})</span>}</h1>
        {can('owner', 'assistant') && <button className="primary" onClick={() => setAdding(true)}>+ طالب جديد</button>}
      </div>

      <div className="filters">
        <input placeholder="بحث بالاسم أو الكود أو الموبايل" value={q} onChange={(e) => setQ(e.target.value)} />
        <select value={groupId} onChange={(e) => setGroupId(e.target.value)}>
          <option value="">كل المجموعات</option>
          {groups.data?.map((g) => <option key={g.id} value={g.id}>{g.name}</option>)}
        </select>
      </div>

      <ErrorBox error={students.error} />
      {students.isLoading ? <p className="muted">جاري التحميل...</p> : (
        <table>
          <thead>
            <tr><th>الكود</th><th>الاسم</th><th>موبايل ولي الأمر</th><th>الصف</th><th>المجموعات</th></tr>
          </thead>
          <tbody>
            {students.data?.data.map((s) => (
              <tr key={s.id}>
                <td><code>{s.code}</code></td>
                <td>{s.name}</td>
                <td dir="ltr">{s.parent_phone}</td>
                <td>{s.grade ?? '—'}</td>
                <td>{s.groups?.map((g) => g.name).join('، ') || '—'}</td>
              </tr>
            ))}
            {students.data?.data.length === 0 && <tr><td colSpan={5} className="empty">لا يوجد طلاب</td></tr>}
          </tbody>
        </table>
      )}

      {adding && <AddStudent groups={groups.data ?? []} onClose={() => setAdding(false)} />}
    </section>
  )
}

function AddStudent({ groups, onClose }: { groups: Group[]; onClose: () => void }) {
  const queryClient = useQueryClient()
  const [form, setForm] = useState({ name: '', parent_phone: '', phone: '', grade: '' })
  const [groupIds, setGroupIds] = useState<number[]>([])

  const mutation = useMutation({
    mutationFn: () => api<Student>('/students', {
      method: 'POST',
      body: { ...form, phone: form.phone || null, grade: form.grade || null, group_ids: groupIds },
    }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['students'] })
      queryClient.invalidateQueries({ queryKey: ['groups'] })
      onClose()
    },
  })

  const toggle = (id: number) => setGroupIds((ids) => (ids.includes(id) ? ids.filter((x) => x !== id) : [...ids, id]))

  return (
    <Modal title="طالب جديد" onClose={onClose}>
      <form onSubmit={(e) => { e.preventDefault(); mutation.mutate() }}>
        <Field label="اسم الطالب" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required error={fieldError(mutation.error, 'name')} />
        <Field label="موبايل ولي الأمر (واتساب)" value={form.parent_phone} onChange={(e) => setForm({ ...form, parent_phone: e.target.value })} required dir="ltr" inputMode="tel" error={fieldError(mutation.error, 'parent_phone')} />
        <Field label="موبايل الطالب (اختياري)" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} dir="ltr" inputMode="tel" error={fieldError(mutation.error, 'phone')} />
        <Field label="الصف (اختياري)" value={form.grade} onChange={(e) => setForm({ ...form, grade: e.target.value })} placeholder="3 ثانوي" />
        {groups.length > 0 && (
          <fieldset className="checks">
            <legend>المجموعات</legend>
            {groups.map((g) => (
              <label key={g.id}><input type="checkbox" checked={groupIds.includes(g.id)} onChange={() => toggle(g.id)} /> {g.name}</label>
            ))}
          </fieldset>
        )}
        <ErrorBox error={mutation.error && Object.keys((mutation.error as { errors?: object }).errors ?? {}).length === 0 ? mutation.error : null} />
        <button className="primary" disabled={mutation.isPending}>حفظ</button>
      </form>
    </Modal>
  )
}
