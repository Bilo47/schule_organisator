// Anmeldung über Keycloak (später auch moin.schule als Identity-Provider in Keycloak).
// Der Browser bekommt per Authorization Code Flow mit PKCE ein kurzlebiges Token (5 Minuten),
// das bei jeder API-Anfrage mitgeschickt und rechtzeitig erneuert wird.
import Keycloak from 'keycloak-js'

const keycloak = new Keycloak({
  url: import.meta.env.VITE_KEYCLOAK_URL ?? 'http://localhost:8180',
  realm: import.meta.env.VITE_KEYCLOAK_REALM ?? 'schulorganisator',
  clientId: import.meta.env.VITE_KEYCLOAK_CLIENT ?? 'frontend',
})

/** Meldet an. Ohne gültige Sitzung leitet Keycloak zur Anmeldeseite weiter. */
export async function anmelden(): Promise<void> {
  await keycloak.init({ onLoad: 'login-required', pkceMethod: 'S256', checkLoginIframe: false })
}

/** Ein gültiges Token, bei Bedarf vorher erneuert. */
export async function token(): Promise<string | undefined> {
  try {
    await keycloak.updateToken(30)
  } catch {
    // Sitzung abgelaufen: neu anmelden.
    await keycloak.login()
  }
  return keycloak.token
}

export function abmelden(): void {
  void keycloak.logout({ redirectUri: window.location.origin })
}
