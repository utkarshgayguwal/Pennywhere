import { everyMonth, rupees } from './sample'
import type { ShapeName } from './stage/shapes'

/** The words of the landing page. Promise only what is built: docs/landing-page/landing-page-plan.md lists what not to claim. */

export const links = [
  { to: '#how', label: 'How it works' },
  { to: '#features', label: 'Features' },
  { to: '#privacy', label: 'Privacy' },
  { to: '#questions', label: 'Questions' },
]

export const page = {
  title: 'Pennywhere: know where every penny went',
}

/** One scene for each shape on the stage, in the order of the page. `side` is where the words stand on a wide screen. */
export type Scene = { id: string; shape: ShapeName; side: 'left' | 'right'; title: string; text: string; tryIt?: 'gap' | 'loan'; points?: string[]; hasAction?: boolean }

const fixed = rupees(everyMonth.reduce((sum, { amount }) => sum + amount, 0))

export const scenes: Scene[] = [
  {
    id: 'top',
    shape: 'sphere',
    side: 'left',
    title: 'Know where every penny went.',
    text: 'Pennywhere turns your bank statement into a clear month. Here, each ball is ₹1,000. Scroll to follow them.',
    hasAction: true,
  },
  {
    id: 'how',
    shape: 'statement',
    side: 'right',
    title: 'Start with your bank’s PDF.',
    text: 'Add a statement from State Bank of India, IndusInd Bank or Airtel Payments Bank. It is read, then thrown away.',
  },
  {
    id: 'sorted',
    shape: 'sorted',
    side: 'left',
    title: 'Every payment finds its place.',
    text: 'Categories are suggested for you. Correct one, and the app can remember it for next time.',
  },
  {
    id: 'features',
    shape: 'pie',
    side: 'right',
    title: 'See where it went.',
    text: 'Your spending by category, down to each payment. Point at a slice, or tap it, to see its share.',
  },
  {
    id: 'proof',
    shape: 'cards',
    side: 'left',
    title: 'Notice what is missing.',
    text: 'Your bank prints a balance beside each payment. If one doesn’t follow from the last, the app shows you where. Take one out:',
    tryIt: 'gap',
  },
  {
    id: 'every-month',
    shape: 'calendar',
    side: 'right',
    title: 'Know what leaves every month.',
    text: `Rent, SIPs, recharges and subscriptions, found in your statements. In this sample, ${fixed}.`,
  },
  {
    id: 'forecast',
    shape: 'graph',
    side: 'left',
    title: 'Look a few months ahead.',
    text: 'A forecast of what your accounts may hold, from what usually comes in and goes out.',
  },
  {
    id: 'goals',
    shape: 'blocks',
    side: 'right',
    title: 'Save up, block by block.',
    text: 'Set a savings goal and see if you are on track. Set budgets for everything else.',
  },
  {
    id: 'loan',
    shape: 'steps',
    side: 'left',
    title: 'Finish a loan sooner.',
    text: 'Take ₹20,00,000 at 8.5%, with ₹25,000 paid each month. Now pay a little more.',
    tryIt: 'loan',
  },
  {
    id: 'agree',
    shape: 'equal',
    side: 'right',
    title: 'Agree with your bank.',
    text: 'When your records and the bank’s balance match, close the month. Its totals then stay the same.',
  },
  {
    id: 'privacy',
    shape: 'lock',
    side: 'left',
    title: 'We ask for very little.',
    text: 'In the app, an admin can’t open your spending unless you allow it.',
    points: ['No bank login', 'No stored PDF', 'No AI unless you want it'],
  },
  {
    id: 'start',
    shape: 'pin',
    side: 'right',
    title: 'Your last statement already has the answer.',
    text: 'Add it, and see where your month went.',
    hasAction: true,
  },
]

export const also = {
  title: 'Also inside',
  items: ['Search every payment', 'Tag a trip or a wedding', 'Split one bill between categories', 'Add cash by hand', 'Remember who owes you', 'See what you own, less what you owe', 'Move money between accounts without counting it as spending', 'Open the real ledger underneath'],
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
