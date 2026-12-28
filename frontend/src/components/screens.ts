export type Screen = { to: string; label: string }

/** Every screen in the menu, in groups. Each screen joins a group when it is built. */
export const screenGroups: { name: string | null; screens: Screen[] }[] = [
  {
    name: null,
    screens: [
      { to: '/', label: 'Dashboard' },
      { to: '/alerts', label: 'Alerts' },
      { to: '/imports', label: 'Import' },
      { to: '/transactions', label: 'Transactions' },
    ],
  },
  {
    name: 'Plan',
    screens: [
      { to: '/recurring', label: 'Recurring' },
      { to: '/budgets', label: 'Budgets' },
      { to: '/goals', label: 'Goals' },
      { to: '/loans', label: 'Loans' },
      { to: '/people', label: 'Who owes what' },
      { to: '/forecast', label: 'Forecast' },
    ],
  },
  {
    name: 'Look back',
    screens: [
      { to: '/tags', label: 'Tags' },
      { to: '/net-worth', label: 'Net worth' },
      { to: '/reports', label: 'Reports' },
      { to: '/ledger', label: 'Ledger' },
      { to: '/months', label: 'Month close' },
    ],
  },
  {
    name: 'Settings',
    screens: [
      { to: '/settings/accounts', label: 'Bank accounts' },
      { to: '/settings/categories', label: 'Categories' },
      { to: '/settings/merchants', label: 'Shops and people' },
      { to: '/settings/rules', label: 'Keyword rules' },
      { to: '/settings/passkeys', label: 'Passkeys' },
      { to: '/settings/ai', label: 'AI apps' },
      { to: '/settings/privacy', label: 'Privacy' },
    ],
  },
]

export const adminScreen: Screen = { to: '/admin', label: 'Admin' }
