afterEach(() => {
  vi.unstubAllEnvs()
  vi.resetModules()
})

async function load(desktop: string) {
  vi.stubEnv('VITE_DESKTOP', desktop)
  vi.stubGlobal('PublicKeyCredential', function () {})
  vi.resetModules()
  const { screenGroups } = await import('../components/screens')
  const { canUsePasskeys } = await import('../features/passkeys/data')
  return { links: screenGroups.flatMap((group) => group.screens.map((screen) => screen.to)), canUsePasskeys: canUsePasskeys() }
}

it('offers passkeys on the website', async () => {
  const { links, canUsePasskeys } = await load('')
  expect(links).toContain('/settings/passkeys')
  expect(canUsePasskeys).toBe(true)
})

it('leaves passkeys out of the desktop app', async () => {
  const { links, canUsePasskeys } = await load('true')
  expect(links).not.toContain('/settings/passkeys')
  expect(links).toContain('/settings/ai')
  expect(canUsePasskeys).toBe(false)
})
