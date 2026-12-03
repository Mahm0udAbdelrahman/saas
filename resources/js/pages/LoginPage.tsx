import { useMutation } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { api, type Session } from '../api'
import { useAuth } from '../auth'
import { ErrorBox, Field, fieldError } from '../ui'

export default function LoginPage() {
  const [mode, setMode] = useState<'login' | 'signup'>('login')

  return (
    <div className="auth-page">
      <div className="card auth-card">
        <h1>إدارة السنتر</h1>
        <div className="tabs">
          <button className={mode === 'login' ? 'active' : ''} onClick={() => setMode('login')}>تسجيل الدخول</button>
          <button className={mode === 'signup' ? 'active' : ''} onClick={() => setMode('signup')}>سنتر جديد</button>
        </div>
        {mode === 'login' ? <LoginForm /> : <SignupForm />}
      </div>
    </div>
  )
}

function LoginForm() {
  const { login } = useAuth()
  const [center, setCenter] = useState(localStorage.getItem('lastCenter') ?? '')
  const [phone, setPhone] = useState('')
  const [password, setPassword] = useState('')

  const mutation = useMutation({
    mutationFn: () => api<Session>('/auth/login', { method: 'POST', tenant: center.trim().toLowerCase(), body: { phone, password } }),
    onSuccess: (session) => {
      localStorage.setItem('lastCenter', session.center.id)
      login(session)
    },
  })

  const submit = (e: FormEvent) => {
    e.preventDefault()
    mutation.mutate()
  }

  return (
    <form onSubmit={submit}>
      <ErrorBox error={mutation.error && !fieldError(mutation.error, 'phone') ? mutation.error : null} />
      <Field label="كود السنتر" value={center} onChange={(e) => setCenter(e.target.value)} required dir="ltr" placeholder="elnour" />
      <Field label="رقم الموبايل" value={phone} onChange={(e) => setPhone(e.target.value)} required dir="ltr" inputMode="tel" error={fieldError(mutation.error, 'phone')} />
      <Field label="كلمة السر" type="password" value={password} onChange={(e) => setPassword(e.target.value)} required dir="ltr" />
      <button className="primary" disabled={mutation.isPending}>{mutation.isPending ? 'جاري الدخول...' : 'دخول'}</button>
    </form>
  )
}

function SignupForm() {
  const { login } = useAuth()
  const [form, setForm] = useState({ center_name: '', slug: '', owner_name: '', phone: '', password: '' })
  const set = (key: keyof typeof form) => (e: { target: { value: string } }) => setForm({ ...form, [key]: e.target.value })

  const mutation = useMutation({
    mutationFn: () => api<Session>('/centers', { method: 'POST', body: form }),
    onSuccess: (session) => {
      localStorage.setItem('lastCenter', session.center.id)
      login(session)
    },
  })

  return (
    <form onSubmit={(e) => { e.preventDefault(); mutation.mutate() }}>
      <Field label="اسم السنتر" value={form.center_name} onChange={set('center_name')} required error={fieldError(mutation.error, 'center_name')} />
      <Field label="كود السنتر (حروف إنجليزي صغيرة وأرقام)" value={form.slug} onChange={(e) => setForm({ ...form, slug: e.target.value.toLowerCase() })} required dir="ltr" placeholder="elnour" error={fieldError(mutation.error, 'slug')} />
      <Field label="اسمك" value={form.owner_name} onChange={set('owner_name')} required error={fieldError(mutation.error, 'owner_name')} />
      <Field label="رقم الموبايل" value={form.phone} onChange={set('phone')} required dir="ltr" inputMode="tel" error={fieldError(mutation.error, 'phone')} />
      <Field label="كلمة السر (8 حروف على الأقل)" type="password" value={form.password} onChange={set('password')} required minLength={8} dir="ltr" error={fieldError(mutation.error, 'password')} />
      <button className="primary" disabled={mutation.isPending}>{mutation.isPending ? 'جاري الإنشاء...' : 'إنشاء السنتر'}</button>
    </form>
  )
}
