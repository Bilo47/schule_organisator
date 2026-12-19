import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import App from './App.tsx'
import { Meldung } from './design/Bausteine'
import { anmelden, abmelden, token } from './anmeldung'
import { setzeTokenQuelle } from './api'

const root = createRoot(document.getElementById('root')!)

anmelden()
  .then(() => {
    setzeTokenQuelle(token)
    root.render(
      <StrictMode>
        <App abmelden={abmelden} />
      </StrictMode>,
    )
  })
  .catch(() => {
    root.render(
      <div style={{ maxWidth: 520, margin: '15vh auto', padding: 16 }}>
        <Meldung ton="fehler" titel="Anmeldung nicht erreichbar">
          Die Anmeldung ist gerade nicht erreichbar. Bitte später erneut versuchen.
        </Meldung>
      </div>,
    )
  })
