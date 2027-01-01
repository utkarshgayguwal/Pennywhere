import { Navigate, Route, Routes } from 'react-router'
import { AppLayout } from './components/AppLayout'
import { PrivacyPage } from './features/access/PrivacyPage'
import { AdminPage } from './features/admin/AdminPage'
import { UserMoneyPage } from './features/admin/UserMoneyPage'
import { BudgetsPage } from './features/budgets/BudgetsPage'
import { DashboardPage } from './features/dashboard/DashboardPage'
import { RecurringPage } from './features/recurring/RecurringPage'
import { ImportPage } from './features/imports/ImportPage'
import { ImportsPage } from './features/imports/ImportsPage'
import { LedgerAccountPage } from './features/ledger/LedgerAccountPage'
import { LedgerPage } from './features/ledger/LedgerPage'
import { MonthPage } from './features/months/MonthPage'
import { MonthsPage } from './features/months/MonthsPage'
import { AiAppsPage } from './features/ai/AiAppsPage'
import { AlertsPage } from './features/alerts/AlertsPage'
import { ForecastPage } from './features/forecast/ForecastPage'
import { GoalsPage } from './features/goals/GoalsPage'
import { LoansPage } from './features/loans/LoansPage'
import { PasskeysPage } from './features/passkeys/PasskeysPage'
import { PeoplePage } from './features/people/PeoplePage'
import { NetWorthPage } from './features/networth/NetWorthPage'
import { CategoriesReport } from './features/reports/CategoriesReport'
import { MoneyFlowReport } from './features/reports/MoneyFlowReport'
import { ReportsPage } from './features/reports/ReportsPage'
import { AccountsPage } from './features/settings/AccountsPage'
import { CategoriesPage } from './features/settings/CategoriesPage'
import { MerchantsPage } from './features/settings/MerchantsPage'
import { RulesPage } from './features/settings/RulesPage'
import { TagsPage } from './features/tags/TagsPage'
import { TransactionsPage } from './features/transactions/TransactionsPage'
import { isAdmin } from './features/auth/session'
import type { User } from './features/auth/session'

/** Every screen of someone who has signed in. */
export function SignedInApp({ user }: { user: User }) {
  return (
    <Routes>
      <Route element={<AppLayout user={user} />}>
        <Route path="/" element={<DashboardPage />} />
        <Route path="/recurring" element={<RecurringPage />} />
        <Route path="/budgets" element={<BudgetsPage />} />
        <Route path="/tags" element={<TagsPage />} />
        <Route path="/goals" element={<GoalsPage />} />
        <Route path="/loans" element={<LoansPage />} />
        <Route path="/people" element={<PeoplePage />} />
        <Route path="/forecast" element={<ForecastPage />} />
        <Route path="/alerts" element={<AlertsPage />} />
        <Route path="/net-worth" element={<NetWorthPage />} />
        <Route path="/reports" element={<ReportsPage />}>
          <Route index element={<Navigate to="/reports/money-flow" replace />} />
          <Route path="money-flow" element={<MoneyFlowReport />} />
          <Route path="categories" element={<CategoriesReport />} />
        </Route>
        <Route path="/ledger" element={<LedgerPage />} />
        <Route path="/ledger/:id" element={<LedgerAccountPage />} />
        <Route path="/months" element={<MonthsPage />} />
        <Route path="/months/:month" element={<MonthPage />} />
        <Route path="/imports" element={<ImportsPage />} />
        <Route path="/imports/:id" element={<ImportPage />} />
        <Route path="/transactions" element={<TransactionsPage />} />
        <Route path="/settings/accounts" element={<AccountsPage />} />
        <Route path="/settings/categories" element={<CategoriesPage />} />
        <Route path="/settings/rules" element={<RulesPage />} />
        <Route path="/settings/merchants" element={<MerchantsPage />} />
        <Route path="/settings/passkeys" element={<PasskeysPage />} />
        <Route path="/settings/ai" element={<AiAppsPage />} />
        <Route path="/settings/privacy" element={<PrivacyPage />} />
        {isAdmin(user) && (
          <>
            <Route path="/admin" element={<AdminPage me={user.id} />} />
            <Route path="/admin/users/:id" element={<UserMoneyPage />} />
          </>
        )}
        <Route path="*" element={<Navigate to="/" replace />} />
      </Route>
    </Routes>
  )
}
