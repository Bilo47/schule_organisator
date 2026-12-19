import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import App from './App.tsx'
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
    root.render(<p className="fehler">Die Anmeldung ist gerade nicht erreichbar. Bitte später erneut versuchen.</p>)
  })
