# Landing page

**In one sentence:** the page a visitor sees before signing in, which shows what Pennywhere does with one set of small moving pieces.

## Example

Someone opens the main address without an account. They see a slowly turning ball made of 62 smaller balls, one for each ₹1,000 of a sample month. As they scroll, the same 62 pieces become the lines of a statement, then rows of blocks sorted by category, then a pie chart, and so on. At the end they form the map pin of the Pennywhere logo, beside “Create your account”.

## How it works

1. The main address (`/`) shows the landing page to a visitor, and the dashboard to someone who has signed in. Any other address still leads a visitor to the sign-in page.
2. The page has 12 scenes. Each scene has one short text and one shape:

   | Scene | Shape | What it shows |
   | --- | --- | --- |
   | Start | Ball | One month of money |
   | How it works | Statement | A PDF being read line by line |
   | Categories | Rows of blocks | Each ₹1,000 in its category |
   | Features | Pie chart | Spending by category |
   | Missing payment | Cards | The gap in a statement, with ₹100 missing |
   | Every month | Calendar | Recurring payments on their days |
   | Forecast | Graph | Balances of the coming months |
   | Savings goal | Blocks | 45 of 60 blocks filled |
   | Loan | Bars | What is owed each year, with and without extra payments |
   | Agree with the bank | Equals sign | ₹24,000 in both places |
   | Privacy | Padlock | What the app never asks for |
   | Last call | Map pin | The logo |

3. **The pieces are never swapped.** All shapes are made of the same 62 pieces, because the sample salary is ₹62,000. The page knows where each piece stands in both shapes, and scrolling moves it from one to the other. Scrolling back moves it back.
4. One piece is copper: the penny to follow. It is the missing payment, the keyhole of the lock and the middle of the pin.
5. Each shape also has a small movement of its own, for example the statement being read. The pause button in the top bar stops these.
6. **Three things to try.** Point at a slice of the pie chart, or tap it, to see its share. Take the recharge, the fuel or the groceries out of the statement, and the gap moves there with the right amount. Move the slider to pay more on the loan, and the bars, the months and the interest change.
7. A thin copper line under the top bar shows how far down the page you are. The top bar also marks the part you are in.
8. After the scenes comes a short list of smaller features, then the questions.

## Rules worth knowing

- The amounts are the real figures of the sample month, and tests check that they add up. The gap in the statement and the loan are calculated, not typed in.
- The picture is only a picture. Everything important in it is also said in the text beside it, for people who use a screen reader.
- Someone whose device asks for less motion sees each shape standing still. One fades out and the next fades in.
- On a wide screen the text and the shape stand beside each other and change sides. On an upright phone the shape is above the text.
- The first question is open from the start. Opening another one closes it.
- **Only promise what is built.** The [plan](../landing-page/landing-page-plan.md) ends with a list of what not to claim, such as live bank connections, alerts by email, or made-up reviews.
- When a feature is added or changes, check the words on this page too. When a bank is added, change the second scene and the first answer.
- Every figure on the page is made up, and the footer says so. Nothing a visitor does there is sent to the server or saved, except the light or dark choice, which stays in their browser.
- Visitors download neither the app nor its charts, and signed-in users don't download this page.
- To move a scene or change its words, edit the list in `content.ts`. For a new shape, add a function to `stage/shapes.ts` that says where each of the 62 pieces stands.

## Where it is in the code

| Part | File |
| --- | --- |
| The scenes, their order, and all longer texts | `frontend/src/features/landing/content.ts` |
| The shapes | `frontend/src/features/landing/stage/shapes.ts` |
| The choice of payment, and the loan slider | `frontend/src/features/landing/sections/TryIt.tsx` |
| Drawing, and moving the pieces while scrolling | `frontend/src/features/landing/stage/Stage.tsx` |
| Sample figures | `sample.ts` in the landing folder |
| Balance check and loan sums | `statement.ts` and `loan.ts` in the same folder, tested in `landing.test.ts` |
| Sizes, and where text and shape stand | `landing.css` in the same folder |
| Top bar, scenes, smaller features, questions and footer | `sections/` in the same folder |
| Who sees which page | `frontend/src/App.tsx` |

## Questions you may be asked

**Why does the page not say what it costs?** The price is not decided yet.

**Can the check find every missing payment?** No. A missing first or last row leaves no gap inside the statement. The page says so. The app helps there by warning when a statement doesn't start where the one before it ended.

**Is it ready for the public?** The page is. Before opening it to everyone, the app still needs hosting, a privacy policy, terms, a contact address, password reset and a way to delete an account.
