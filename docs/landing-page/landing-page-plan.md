# Landing page plan for Pennywhere

Written 27 December 2026, before any page was built. The page now exists: see `docs/modules/landing-page.md`. The evidence is in `landing-page-research.md`.
**Rule for this file:** only promise what is built. The list at the end says what not to claim.

## The idea in one line

Most rivals say "see where your money goes". Pennywhere can say something stronger: **see where it went, and see proof that nothing is missing.** The balance check is what the page should be built around.

## Who the page talks to

1. **First:** someone in India with an SBI, IndusInd or Airtel Payments Bank account who can't remember where the money went.
2. **Second:** someone who cares about real books, such as an accountant. Give them one section, not the headline.

## Sections, in order

The copy is a first draft. "Seen on" points to the research file.

### 1. Top bar
- Logo, How it works, Features, Privacy, Questions, **Sign in**, and a **Create account** button.
- Seen on: almost every site.

### 2. Hero
- **Headline:** Know where every penny went.
- **Text:** Upload your bank statement PDF. Pennywhere sorts every payment, checks every balance, and shows what is left to spend.
- **Main button:** Create your account → `/register`. **Second button:** See how it works → section 4.
- **Small line below:** No bank login. Your PDF is never stored. Works with SBI, IndusInd Bank and Airtel Payments Bank.
- **Picture:** the real dashboard with made-up data.
- Why: name the banks here, so nobody signs up and then finds theirs is not supported.

### 3. Three questions
Three short cards, each with a small piece of a real screen:

| Question | Answer | Shows |
| --- | --- | --- |
| Where did my money go? | Spending by category, down to each payment | Spending ring |
| What leaves every month anyway? | SIPs, EMIs, recharges and subscriptions in one total | Fixed monthly outflow |
| Do my records agree with the bank? | Every balance compared with the one the bank printed | Month close |

### 4. How it works
1. **Add your account and upload the PDF.** Type its password if it has one. It is used once and never saved.
2. **Check the preview.** Categories are suggested. Change what is wrong. Nothing is saved to your ledger until you agree.
3. **See your month.** Dashboard, recurring payments and budgets fill themselves.
- Seen on: YNAB, Lunch Money, myBankStatementAnalysis, TaxFetch, Kedil Tracker.

### 5. The proof: a missing payment gets found (the signature section)
Show this small statement, with the last row marked:

| Payment | Amount | Bank's balance | Should be | |
| --- | --- | --- | --- | --- |
| Start | | ₹10,000 | | |
| Café | −₹250 | ₹9,750 | ₹9,750 | Fits |
| Fuel | −₹500 | ₹9,150 | ₹9,250 | ₹100 is missing |

- **Heading:** If a payment is missing, you'll know.
- **Text:** Your bank prints a balance beside each payment. Pennywhere checks that each one follows from the last.
- Exact limit: a missing first or last row can't be proven this way. The app warns when a statement doesn't start where the previous one ended. So don't write "nothing can ever be missed".
- A good place for one small animation: the rows tick one by one, then the last one turns to "₹100 is missing". Respect reduced-motion settings.

### 6. Features, in four groups
Not 25 tiles. Four groups, each with one picture and up to four short lines:

| Group | Lead with | Also mention |
| --- | --- | --- |
| **See** | Dashboard with movable blocks; the money story, a few plain sentences about your month | Search, tags, net worth, money-flow chart |
| **Plan** | Free to spend; budgets | Savings goals, forecast, alerts in the app |
| **Tidy up** | Remembers the category you choose for a shop | Transfers between your accounts don't count as spending, split payments, cash entries |
| **Go deeper** | Real double-entry ledger; month close | Trial balance, saved reports, CSV export |

### 7. One worked example: the loan planner
- **Heading:** What does paying a little extra save?
- **Text:** You owe ₹20,00,000 at 8.5%, with an EMI of ₹25,000. Pay ₹1,00,000 now and ₹5,000 extra each month. The loan ends 2 years 10 months sooner and costs about ₹3,31,650 less interest.
- Add "An estimate, not advice."
- These numbers were recalculated on 27 December 2026 and match the app's guide.
- Optional later: make it a small calculator that works without an account. Kedil uses free calculators to bring people in.

### 8. Privacy
- **Heading:** Your money is your business. *(Kedil uses nearly this heading. Prefer:* **We ask for very little.***)*
- Four short facts:
  - We never ask for your bank login or UPI PIN.
  - Your PDF and its password are never stored. The payments read from it are saved in your account.
  - Nobody running Pennywhere can open your spending without your permission. You choose 1, 7 or 30 days, can stop it at any time, and see every look.
  - No AI service receives your data, unless the user connects an AI app (since 28 December 2026).
- The third fact is about the app's admin screens. Whoever runs the server can technically reach the database, so word it as "in the app, an admin can't open your spending unless you allow it".

### 9. Questions
1. Which banks work?
2. Do you need my bank password? (No. Only the PDF's own password, used once.)
3. What happens to my PDF?
4. What if a payment gets the wrong category?
5. Does it work with a scanned statement? (No, the PDF must contain text.)
6. Does it update by itself? (No, only when you add a statement.)
7. Can I get my data out? (Yes, as CSV.)
8. What does it cost? (Only once decided, see below.)

### 10. Last call and footer
- **Heading:** Your last statement already has the answer.
- Button: Create your account.
- Footer: Privacy, Terms, Contact, Sign in. "Pennywhere gives no investment advice."

## Every feature on your list, and where it goes

| Feature | On the page |
| --- | --- |
| Statement import, 3 banks | Hero, How it works, Questions |
| Automatic categories, keyword rules, shops and people | How it works, Tidy up |
| Dashboard with movable blocks | Hero picture, See |
| Recurring payments | Three questions |
| Free to spend, money story | Plan, See |
| Month close, balance check | The proof, Three questions |
| Ledger screen | Go deeper |
| Transfers, entries by hand, split payments | Tidy up |
| Matching entries with bank rows (one or several) | Too detailed. Leave out |
| Budgets, savings goals, forecast, alerts | Plan |
| Loan planner | Its own example |
| Tags, net worth, money-flow chart, transaction search | See |
| Categories month by month, saved reports and lists, CSV export | Go deeper |
| Admin access with permission, and its log | Privacy |
| Sign-in, roles, admin screen, all-user totals | Leave out. Visitors don't need them |
| Saving your own UPI IDs | Built on 29 December 2026, but not on the page yet |

## Do not claim

Bank sync or live updates · "all Indian banks" · scanned statements · email or phone alerts · an app in an app store · AI of any kind · teaching it a new bank · switching features off · several dashboards · Ctrl+K · bulk undo · April to March years · family sharing · end-to-end encryption · "bank-level security" · user counts, ratings or reviews (there are none yet; never invent them).

`docs/product.md` describes some of these as if they exist. They are not built.

## To settle before the page goes public

- [ ] **Price.** Nothing is decided. Don't write "free" until it is.
- [ ] **Where it runs.** The notes name no hosting. "Create account" only makes sense once the app is online.
- [ ] **Privacy policy, terms and a contact address.** The project docs mention none. The docs also advise legal advice before opening to the public.
- [x] **Password reset.** Built on 28 December 2026. Before many people use the app, move from Gmail to a mail service, because Gmail limits how many emails go out in a day.
- [ ] **Deleting your account.** Not built: `backend/routes/api.php` has no route for it. Kedil promises it on its home page. Do not promise it here until it exists.
- [ ] **Phone layout.** It was on the unmerged branch `feature/responsive` on 27 December 2026. Merge it before saying the app works on phones.

## Notes for building it

- Route: a signed-out visitor at `/` sees the landing page; a signed-in one keeps the dashboard at `/`. Today `frontend/src/App.tsx` sends signed-out visitors to `/sign-in`. Other addresses should keep doing that.
- Look: use the app's own colours from `frontend/src/index.css` and `components/Logo.tsx`. Accent `#17614a` on light, `#7fcbb0` on dark. Support both modes.
- Load the page without the dashboard's chart code, so it opens fast.
- Screenshots: made-up data only, never a real statement.
- Page title and description, one `h1`, a share image, and alt text on every picture.
- Amounts in Indian grouping (₹20,00,000), dates dd/mm/yyyy.
- Must work from 360 px wide to a laptop, and with the keyboard only.
- Plain, calm wording. Explain "ledger" and "month close" in a few words where they first appear.
