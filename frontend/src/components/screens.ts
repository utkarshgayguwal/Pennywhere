import { isDesktop } from '../lib/desktop'

/** `icon` is the path of a line drawing on a grid of 24 by 24, for Icon.tsx. */
export type Screen = { to: string; label: string; icon: string }

/** Every screen in the menu, in groups. Each screen joins a group when it is built. */
export const screenGroups: { name: string | null; screens: Screen[] }[] = [
  {
    name: null,
    screens: [
      { to: '/', label: 'Dashboard', icon: 'M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1Z' },
      { to: '/alerts', label: 'Alerts', icon: 'M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15ZM10 20.5h4' },
      { to: '/imports', label: 'Import', icon: 'M12 15V4m-4 4 4-4 4 4M5 15v4a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4' },
      { to: '/transactions', label: 'Transactions', icon: 'M4 8h14m-3.5-3.5L18 8l-3.5 3.5M20 16H6m3.5-3.5L6 16l3.5 3.5' },
    ],
  },
  {
    name: 'Plan',
    screens: [
      { to: '/recurring', label: 'Recurring', icon: 'M4 11a8 8 0 0 1 14-4.5l2 2M20 4v4.5h-4.5M20 13a8 8 0 0 1-14 4.5l-2-2M4 20v-4.5h4.5' },
      { to: '/budgets', label: 'Budgets', icon: 'M11 5a7.75 7.75 0 1 0 8 8h-8ZM15 4.5A7.75 7.75 0 0 1 19.5 9H15Z' },
      { to: '/goals', label: 'Goals', icon: 'M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16ZM12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM12 12h.01' },
      { to: '/loans', label: 'Loans', icon: 'M3.5 7h17v10h-17ZM12 9.75a2.25 2.25 0 1 0 0 4.5 2.25 2.25 0 0 0 0-4.5ZM6.5 12h.01M17.5 12h.01' },
      { to: '/people', label: 'Who owes what', icon: 'M9 5a3.25 3.25 0 1 0 0 6.5A3.25 3.25 0 0 0 9 5ZM3 19.5c0-3 2.5-5 6-5s6 2 6 5M15.5 5.3a3.25 3.25 0 0 1 0 5.9M17.5 14.9c2.1.7 3.5 2.3 3.5 4.6' },
      { to: '/forecast', label: 'Forecast', icon: 'm4 17 5.5-5.5L13 15l7-7M15 8h5v5' },
    ],
  },
  {
    name: 'Look back',
    screens: [
      { to: '/tags', label: 'Tags', icon: 'M4 5v6.6l8.4 8.4 7.6-7.6L11.6 4H5a1 1 0 0 0-1 1ZM8.25 8.25h.01' },
      { to: '/net-worth', label: 'Net worth', icon: 'M12 3.5 3.5 8l8.5 4.5L20.5 8ZM3.5 12l8.5 4.5 8.5-4.5M3.5 16l8.5 4.5 8.5-4.5' },
      { to: '/reports', label: 'Reports', icon: 'M4 20h16M7 16v-5M12 16V6M17 16V9' },
      { to: '/ledger', label: 'Ledger', icon: 'M19 17H6.5a1.5 1.5 0 0 0 0 3H19V4H6.5A1.5 1.5 0 0 0 5 5.5v13M9 8h6' },
      { to: '/months', label: 'Month close', icon: 'M5 6h14v14H5ZM5 10h14M8.5 4v3.5M15.5 4v3.5M9.5 15l2 2 3.5-3.5' },
    ],
  },
  {
    name: 'Settings',
    screens: [
      { to: '/settings/accounts', label: 'Bank accounts', icon: 'm4 9.5 8-5.5 8 5.5ZM4 20h16M6.5 12.5V17M12 12.5V17M17.5 12.5V17' },
      { to: '/settings/categories', label: 'Categories', icon: 'M4.5 4.5h6v6h-6ZM13.5 4.5h6v6h-6ZM4.5 13.5h6v6h-6ZM13.5 13.5h6v6h-6Z' },
      { to: '/settings/merchants', label: 'Shops and people', icon: 'M5 11.5V20h14v-8.5M5.5 4h13L20 9a2.67 2.67 0 0 1-5.33 0 2.67 2.67 0 0 1-5.34 0A2.67 2.67 0 0 1 4 9ZM10 20v-5h4v5' },
      { to: '/settings/rules', label: 'Keyword rules', icon: 'M4 5h16l-6.25 7.5V19l-3.5-2v-4.5Z' },
      // The desktop app can't use passkeys.
      ...(isDesktop ? [] : [{ to: '/settings/passkeys', label: 'Passkeys', icon: 'M8 11.5a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM11 12.5 19.5 4M16 7.5l3 3' }]),
      { to: '/settings/ai', label: 'AI apps', icon: 'm11 4 1.9 5.1L18 11l-5.1 1.9L11 18l-1.9-5.1L4 11l5.1-1.9ZM18.5 16v4M16.5 18h4' },
      { to: '/settings/privacy', label: 'Privacy', icon: 'M12 3.5 5 6v5.5c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6ZM9 12l2 2 4-4' },
    ],
  },
]

export const adminScreen: Screen = { to: '/admin', label: 'Admin', icon: 'M4 7h9M17 7h3M4 17h3M11 17h9M15 5a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM9 15a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z' }
