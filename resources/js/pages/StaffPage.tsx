import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth'
import { ROLE_LABELS, type Role, type User } from '../types'
import { ErrorBox, Field, fieldError, Modal } from '../ui'

export default function StaffPage() {
  const { session } = useAuth()
  const queryClient = useQueryClient()
  const [adding, setAdding] = useState(false)
  const users = useQuery({ queryKey: ['users'], queryFn: () => api<User[]>('/users') })

  const toggle = useMutation({
    mutationFn: (u: User) => api(`/users/${u.id}`, { method: 'PATCH', body: { active: !u.active } }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['users'] }),
  })

  return (
    <section>
      <div className="page-head">
        <h1>فريق العمل</h1>
        <button className="primary" onClick={() => setAdding(true)}>+ إضافة</button>
      </div>
      <ErrorBox error={users.error ?? toggle.error} />
      <table>
        <thead><tr><th>الاسم</th><th>الموبايل</th><th>الصلاحية</th><th>الحالة</th></tr></thead>
        <tbody>
          {users.data?.map((u) => (
            <tr key={u.id}>
              <td>{u.name}</td>
              <td dir="ltr">{u.phone}</td>
              <td>{ROLE_LABELS[u.role]}</td>
              <td>
                {u.id === session?.user.id ? 'أنت' : (
                  <button className={`ghost ${u.active ? '' : 'danger'}`} onClick={() => toggle.mutate(u)}>
                    {u.active ? 'نشط (إيقاف)' : 'موقوف (تفعيل)'}
                  </button>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      {adding && <AddStaff onClose={() => setAdding(false)} />}
    </section>
  )
}

function AddStaff({ onClose }: { onClose: () => void }) {
  const queryClient = useQueryClient()
  const [form, setForm] = useState({ name: '', phone: '', password: '', role: 'assistant' as Role })

  const mutation = useMutation({
    mutationFn: () => api<User>('/users', { method: 'POST', body: form }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] })
      onClose()
    },
  })

  return (
    <Modal title="إضافة عضو للفريق" onClose={onClose}>
      <form onSubmit={(e) => { e.preventDefault(); mutation.mutate() }}>
        <Field label="الاسم" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required error={fieldError(mutation.error, 'name')} />
        <Field label="رقم الموبايل (للدخول)" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} required dir="ltr" inputMode="tel" error={fieldError(mutation.error, 'phone')} />
        <Field label="كلمة السر" type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required minLength={8} dir="ltr" error={fieldError(mutation.error, 'password')} />
        <label className="field">
          <span>الصلاحية</span>
          <select value={form.role} onChange={(e) => setForm({ ...form, role: e.target.value as Role })}>
            <option value="assistant">مساعد: يسجل الطلاب والحضور والفلوس</option>
            <option value="teacher">مدرس: يشوف مجموعاته بس</option>
            <option value="owner">صاحب السنتر: كل الصلاحيات</option>
          </select>
        </label>
        <button className="primary" disabled={mutation.isPending}>حفظ</button>
      </form>
    </Modal>
  )
}
