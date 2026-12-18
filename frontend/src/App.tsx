import { useEffect, useState } from 'react'

type BackendStatus =
  | { state: 'laden' }
  | { state: 'ok'; version: string }
  | { state: 'fehler' }

export default function App() {
  const [status, setStatus] = useState<BackendStatus>({ state: 'laden' })

  useEffect(() => {
    fetch('/api/status')
      .then((res) => (res.ok ? res.json() : Promise.reject(res.status)))
      .then((data: { version: string }) => setStatus({ state: 'ok', version: data.version }))
      .catch(() => setStatus({ state: 'fehler' }))
  }, [])

  return (
    <main>
      <h1>Schul-Organisator</h1>
      <p>Stundenpläne, Vertretungen und Abrechnung an einem Ort.</p>
      <p role="status">
        {status.state === 'laden' && 'Verbinde mit dem Backend …'}
        {status.state === 'ok' && `Backend erreichbar (Version ${status.version})`}
        {status.state === 'fehler' && 'Backend nicht erreichbar'}
      </p>
    </main>
  )
}
