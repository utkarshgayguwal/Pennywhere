/** True in the version built for the desktop app, which has no visitors and can't use passkeys. */
export const isDesktop = import.meta.env.VITE_DESKTOP === 'true'
