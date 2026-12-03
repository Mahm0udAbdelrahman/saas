import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api'
import { useAuth } from '../auth'
import { DAY_LABELS, type Group, type ScheduleSlot, type User } from '../types'
import { ErrorBox, Field, fieldError, Modal } from '../ui'

export function scheduleText(schedule: ScheduleSlot[] | null) {
  return schedule?.map((s) => `${DAY_LABELS[s.day]} ${s.time}`).join(' · ') || '—'
}

export default function GroupsPage() {
  const { can } = useAuth()
  const [adding, setAdding] = useState(false)
  const groups = useQuery({ queryKey: ['groups'], queryFn: () => api<Group[]>('/groups') })

  return (
    <section>
      <div className="page-head">
        <h1>المجموعات</h1>
        {can('owner') && <button className="primary" onClick={() => setAdding(true)}>+ مجموعة جديدة</button>}
      </div>
      <ErrorBox error={groups.error} />
      <div className="grid">
        {groups.data?.map((g) => (
          <Link key={g.id} to={`/groups/${g.id}`} className="card group-card">
            <h3>{g.name}</h3>
            <p className="muted">{g.grade ?? ''} {g.teacher && `· ${g.teacher.name}`}</p>
            <p>{scheduleText(g.schedule)}</p>
            <p><strong>{g.students_count}</strong> طالب · {Number(g.monthly_fee)} جنيه/شهر</p>
          </Link>
        ))}
        {groups.data?.length === 0 && <p className="muted">لا توجد مجموعات بعد.</p>}
      </div>
      {adding && <AddGroup onClose={() => setAdding(false)} />}
    </section>
  )
}

function AddGroup({ onClose }: { onClose: () => void }) {
  const queryClient = useQueryClient()
  const staff = useQuery({ queryKey: ['users'], queryFn: () => api<User[]>('/users') })
  const [form, setForm] = useState({ name: '', grade: '', monthly_fee: '', teacher_id: '' })
  const [schedule, setSchedule] = useState<ScheduleSlot[]>([{ day: 'sat', time: '16:00' }])

  const mutation = useMutation({
    mutationFn: () => api<Group>('/groups', {
      method: 'POST',
      body: {
        name: form.name,
        grade: form.grade || null,
        monthly_fee: form.monthly_fee || 0,
        teacher_id: form.teacher_id ? Number(form.teacher_id) : null,
        schedule,
      },
    }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['groups'] })
      onClose()
    },
  })

  const updateSlot = (i: number, patch: Partial<ScheduleSlot>) =>
    setSchedule((slots) => slots.map((s, j) => (j === i ? { ...s, ...patch } : s)))

  return (
    <Modal title="مجموعة جديدة" onClose={onClose}>
      <form onSubmit={(e) => { e.preventDefault(); mutation.mutate() }}>
        <Field label="اسم المجموعة" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required placeholder="تالتة ثانوي - سبت وتلات" error={fieldError(mutation.error, 'name')} />
        <Field label="الصف" value={form.grade} onChange={(e) => setForm({ ...form, grade: e.target.value })} placeholder="3 ثانوي" />
        <Field label="الاشتراك الشهري (جنيه)" type="number" min={0} value={form.monthly_fee} onChange={(e) => setForm({ ...form, monthly_fee: e.target.value })} error={fieldError(mutation.error, 'monthly_fee')} />
        <label className="field">
          <span>المدرس</span>
          <select value={form.teacher_id} onChange={(e) => setForm({ ...form, teacher_id: e.target.value })}>
            <option value="">—</option>
            {staff.data?.filter((u) => u.role !== 'assistant').map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
          </select>
        </label>
        <fieldset className="checks">
          <legend>المواعيد</legend>
          {schedule.map((slot, i) => (
            <div key={i} className="row">
              <select value={slot.day} onChange={(e) => updateSlot(i, { day: e.target.value as ScheduleSlot['day'] })}>
                {Object.entries(DAY_LABELS).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
              </select>
              <input type="time" value={slot.time} onChange={(e) => updateSlot(i, { time: e.target.value })} required />
              <button type="button" className="ghost" onClick={() => setSchedule((s) => s.filter((_, j) => j !== i))}>حذف</button>
            </div>
          ))}
          <button type="button" className="ghost" onClick={() => setSchedule((s) => [...s, { day: 'sat', time: '16:00' }])}>+ ميعاد</button>
        </fieldset>
        <ErrorBox error={mutation.error} />
        <button className="primary" disabled={mutation.isPending}>حفظ</button>
      </form>
    </Modal>
  )
}
