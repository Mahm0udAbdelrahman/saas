import type { InputHTMLAttributes, ReactNode } from 'react'
import { ApiError } from './api'

export function Field({ label, error, ...input }: { label: string; error?: string } & InputHTMLAttributes<HTMLInputElement>) {
  return (
    <label className="field">
      <span>{label}</span>
      <input {...input} aria-invalid={!!error} />
      {error && <small className="error">{error}</small>}
    </label>
  )
}

export function ErrorBox({ error }: { error: unknown }) {
  if (!error) return null
  const message = error instanceof ApiError ? error.message : 'حدث خطأ غير متوقع.'
  return <div className="alert">{message}</div>
}

export function fieldError(error: unknown, name: string) {
  return error instanceof ApiError ? error.field(name) : undefined
}

export function Modal({ title, onClose, children }: { title: string; onClose: () => void; children: ReactNode }) {
  return (
    <div className="modal-backdrop" onClick={onClose}>
      <div className="modal" role="dialog" aria-label={title} onClick={(e) => e.stopPropagation()}>
        <header>
          <h2>{title}</h2>
          <button className="ghost" onClick={onClose} aria-label="إغلاق">✕</button>
        </header>
        {children}
      </div>
    </div>
  )
}
