# Landing page

**In one sentence:** the page a visitor sees before signing in, which explains what Pennywhere does and lets them try parts of it with made-up figures.

## Example

Someone opens the main address without an account. A sample month falls into place as piles of coins, one coin for each ₹1,000: 18 for the home, 9 for food, 14 left. Further down, they take a ₹100 recharge out of a small statement, and the page answers “₹100 is missing between Café and Fuel”. They press “Create your account”.

## How it works

1. The main address (`/`) shows the landing page to a visitor, and the dashboard to someone who has signed in. Any other address still leads a visitor to the sign-in page.
2. The sections come in this order: the coins, what the bank writes and how Pennywhere reads it, three steps, the missing payment check, features, loan example, privacy, questions, and a last call to sign up.
3. **The missing payment check** really calculates. Each balance has to be the one before it plus or minus the payment. When a payment is taken out, the next balance no longer fits, and the gap is the missing amount.
4. **The loan example** really calculates too, month by month: first the interest, then the EMI. The loan planner in the app does this with your own loan.
5. Things move while you scroll. The library GSAP does this. The coins drop, the bank's text turns into names as you scroll, and the statement is checked row by row when you reach it.

## Rules worth knowing

- The coins are the real figures of the sample month. A test checks that they add up to everything earned.
- Green, copper, mint and paper sections look the same in light and dark mode. The sections between them follow the mode.
- On a laptop, How it works, Privacy and Questions fill the window below the top bar, with the content in the middle. On a short window the spacing and large figures shrink first; what still doesn't fit is scrolled.
- The first question is open from the start. Opening another one closes it.
- **Only promise what is built.** The [plan](../landing-page/landing-page-plan.md) ends with a list of what not to claim, such as live bank connections, alerts by email, or made-up reviews.
- When a feature is added or changes, check the words on this page too. When a bank is added, change the opening line and the first answer.
- Every figure on the page is made up, and the footer says so. Nothing a visitor does there is sent to the server or saved, except the light or dark choice, which stays in their browser.
- Someone whose device asks for less motion sees the finished page at once, without movement.
- Visitors download neither the app nor its charts, and signed-in users don't download this page.
- To move, add or remove a section, change one line in the list in `LandingPage.tsx`.

## Where it is in the code

| Part | File |
| --- | --- |
| Order of the sections | `frontend/src/features/landing/LandingPage.tsx` |
| All longer texts, questions and answers | `frontend/src/features/landing/content.ts` |
| Sample figures | `frontend/src/features/landing/sample.ts` |
| Balance check and loan sums | `statement.ts` and `loan.ts` in the same folder, tested in `landing.test.ts` |
| The coins | `coins.tsx` in the same folder |
| Colours of the sections | `landing.css` in the same folder (`on-green`, `on-copper`, `on-mint`, `on-paper`) |
| Sections that fill the window, and the space around them | `landing.css` in the same folder (`landing-screen`, `landing-room`) |
| Movement | `motion.ts` in the same folder |
| Each section | `sections/` in the same folder |
| Who sees which page | `frontend/src/App.tsx` |

## Questions you may be asked

**Why does the page not say what it costs?** The price is not decided yet.

**Can the check find every missing payment?** No. A missing first or last row leaves no gap inside the statement. The page says so. The app helps there by warning when a statement doesn't start where the one before it ended.

**Is it ready for the public?** The page is. Before opening it to everyone, the app still needs hosting, a privacy policy, terms, a contact address, password reset and a way to delete an account.
