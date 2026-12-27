import type { Payment } from './statement'

/** The words of the landing page. Promise only what is built: docs/landing-page/landing-page-plan.md lists what not to claim. */

export const links = [
  { to: '#how', label: 'How it works' },
  { to: '#proof', label: 'The proof' },
  { to: '#features', label: 'Features' },
  { to: '#privacy', label: 'Privacy' },
  { to: '#questions', label: 'Questions' },
]

export const page = {
  title: 'Pennywhere: know where every penny went',
}

export const hero = {
  title: ['Know where', 'every penny', 'went.'],
  text: 'Upload your bank statement PDF. Pennywhere sorts every payment, checks every balance, and shows what is left to spend.',
  facts: 'No bank login. Your PDF is never stored. Works with SBI, IndusInd Bank and Airtel Payments Bank.',
  coins: 'One sample month. Each coin is ₹1,000.',
}

export const reads = {
  before: 'Your bank writes this.',
  after: 'Pennywhere reads it.',
}

export const how = {
  title: 'From a PDF to a clear month',
  steps: [
    { title: 'Add the PDF', text: 'Choose your bank account and upload its statement. If the PDF has a password, it is used once and never saved.' },
    { title: 'Check the preview', text: 'Categories are suggested for you. Change what is wrong. Nothing is saved until you agree.' },
    { title: 'See your month', text: 'The dashboard, recurring payments and budgets fill themselves, and you see what is left to spend.' },
  ],
}

const payments: Payment[] = [
  { id: 'cafe', name: 'Café', amount: -250n },
  { id: 'recharge', name: 'Recharge', amount: -100n },
  { id: 'fuel', name: 'Fuel', amount: -500n },
  { id: 'groceries', name: 'Groceries', amount: -1240n },
  { id: 'refund', name: 'Refund', amount: 300n },
]

export const proof = {
  title: 'If a payment is missing, you’ll know.',
  text: 'Your bank prints a balance beside each payment. Pennywhere checks that each one follows from the last.',
  start: 10000n,
  payments,
  // The first and the last row can't be proven this way, so nobody can take them out.
  canTakeOut: ['recharge', 'fuel', 'groceries'],
  limit: 'A missing first or last row can’t be found this way. For that, the app warns you when a statement doesn’t start where the one before it ended.',
}

export const features = {
  title: 'Your whole month in one place',
  where: { title: 'Where did my money go?', text: 'Spending by category, down to each payment.' },
  fixed: { title: 'What leaves every month anyway?', text: 'SIPs, EMIs, recharges and subscriptions in one total.' },
  closed: { title: 'Do my records agree with the bank?', text: 'When both balances match, close the month. Its totals then stay the same.' },
  budgets: { title: 'Budgets', text: 'By month or by year.' },
  forecast: { title: 'Forecast', text: 'What your accounts may hold in the coming months.' },
  remember: { title: 'Correct it once', text: 'Choose a category for a shop, and the app remembers it.' },
  goals: { title: 'Savings goals', text: 'See if you are on track.' },
  owes: { title: 'Who owes what', text: 'Money you lent, and money you still have to pay back.' },
  // Read as one sentence.
  more: ['Search every payment', 'tag a wedding or a trip', 'split one bill between categories', 'add cash by hand', 'move money between your accounts without counting it as spending', 'see what you own, less what you owe', 'open the ledger and its trial balance', 'download your transactions as CSV files'],
}

export const loan = {
  title: 'What does paying a little extra save?',
  text: 'Move the sliders. In the app, the loan planner does this with your own loan and shows it year by year.',
  note: 'An estimate, not advice. It assumes that the rate stays the same and that your bank ends the loan sooner instead of lowering the EMI.',
}

export const privacy = {
  title: 'We ask for very little.',
  facts: [
    { title: 'No bank login', text: 'We never ask for your bank password or UPI PIN.' },
    { title: 'No stored PDF', text: 'Your PDF and its password are never kept. The payments read from it are saved in your account.' },
    { title: 'No looking without asking', text: 'In the app, an admin can’t open your spending unless you allow it. You choose 1, 7 or 30 days, can stop it at any time, and see every look.' },
    { title: 'No AI service', text: 'Fixed rules sort your payments. Nothing is sent to an AI service.' },
  ],
}

export const questions = {
  title: 'Questions',
  items: [
    { question: 'Which banks work?', answer: 'State Bank of India, IndusInd Bank and Airtel Payments Bank. Statements of other banks can’t be read yet.' },
    { question: 'Do you need my bank password?', answer: 'No. Some statement PDFs have a password of their own. That one is used once to open the file, and is never saved.' },
    { question: 'What happens to my PDF?', answer: 'It is read and then thrown away. Your account keeps the payments, not the file.' },
    { question: 'What if a payment gets the wrong category?', answer: 'Choose another one. For a shop or person, the app can remember your choice. You can also write rules of your own, such as “metro” means Transport.' },
    { question: 'Does it work with a scanned statement?', answer: 'No. The PDF must contain text, like the one you download from your bank’s website or app.' },
    { question: 'Does it update by itself?', answer: 'No. It knows what is in the statements you add. That is also why it needs no link to your bank.' },
    { question: 'Can I get my data out?', answer: 'Yes. Your transactions and the report by category can be downloaded as CSV files, which open in any spreadsheet.' },
  ],
}

export const last = { title: 'Your last statement already has the answer.' }
