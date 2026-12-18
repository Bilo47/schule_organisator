import { render, screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import App from './App'

describe('App', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('zeigt den Backend-Status an', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue({ ok: true, json: () => Promise.resolve({ version: '0.0.1' }) }),
    )
    render(<App />)
    expect(screen.getByRole('heading', { name: 'Schul-Organisator' })).toBeInTheDocument()
    expect(await screen.findByText('Backend erreichbar (Version 0.0.1)')).toBeInTheDocument()
  })

  it('meldet, wenn das Backend nicht erreichbar ist', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('offline')))
    render(<App />)
    expect(await screen.findByText('Backend nicht erreichbar')).toBeInTheDocument()
  })
})
