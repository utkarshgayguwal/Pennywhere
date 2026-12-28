# AI apps

**In one sentence:** an AI app of your own, such as Claude Code, can ask Pennywhere for your totals and answer questions about your money, but it can't see single payments or change anything.

## Example

You ask Claude Code “how much more did I spend on food than last month?”.

1. The AI sees that Pennywhere offers a tool called “compare periods”, and asks it for the two months.
2. Pennywhere adds up both months from your ledger and works out the difference: ₹4,200.00, ₹3,000.00 and ₹1,200.00.
3. The AI turns that into a sentence.

Pennywhere itself contains no AI. It only answers, in a common language for such questions that is called MCP.

## What it can ask

| Tool | Answer |
| --- | --- |
| Period totals | Earned, spent, invested, paid on loans, lent to people, and what is left over |
| Category totals | Each category and sub-category, and each category month by month |
| Compare periods | Two periods side by side, with the difference worked out |
| Recurring totals | What leaves every month, in total and for each kind, such as subscriptions |
| Budget totals | Each limit of a month, what is spent and what is left |
| Monthly totals | Earned, spent and invested month by month, the average of a full month, and the share you kept |
| Net worth totals | What you own less what you owe, today and month by month, and what people owe you in total |
| Goal totals | How far each savings goal is, and whether you get there in time |
| Loan totals | What is still owed, the EMIs, when each loan ends and the interest still to pay |
| Loan extra | What paying more on a loan would save. Nothing is paid or changed |
| Forecast totals | What your bank accounts will probably hold in 3, 6 or 12 months |
| Tag totals | What was spent under each tag, such as “Goa trip” |
| Records status | How complete your records are: payments to review, waiting statements and months to close |

Questions you can try:

- “In which month did I spend the most this year?”
- “If I pay ₹2,000 more on my bike loan every month, how much do I save?”
- “Will I reach my laptop goal in time?”
- “Can I trust the numbers for last month?”

It never gets single payments, shops, people, account numbers or UPI IDs. It does get the names that you gave to categories, goals, loans and tags. If you named one after a person, such as a tag “Gift for Asha”, the AI sees that name.

## Two ways to connect

| | On the same computer | With a token |
| --- | --- | --- |
| How | Claude Code starts `php artisan app:mcp` itself | Claude Code calls the address `/mcp` of the server |
| Must Pennywhere be running? | No, only MySQL | Yes |
| How it knows you | Your email is in the settings | By the token |
| For whom | Whoever runs the server | Any user |

### Set it up

1. Make a **new, empty folder**, for example `~/pennywhere-ai`. Don't use the folder of the project.
2. Save the settings there as `pennywhere.json`.
   - **With a token:** open “AI apps” in the settings of Pennywhere, connect one, and copy the settings it shows.
   - **On the same computer:** use these, with your own path and email.

     ```json
     {
       "mcpServers": {
         "pennywhere": {
           "command": "php",
           "args": ["/full/path/to/backend/artisan", "app:mcp", "you@example.com"]
         }
       }
     }
     ```

3. Open a terminal in that folder and start Claude Code with this command, each time:

   ```sh
   claude --tools "" --strict-mcp-config --mcp-config pennywhere.json --allowedTools "mcp__pennywhere"
   ```

4. Type `/mcp` to see whether Pennywhere is connected, and then ask your question.

| Part of the command | What it does |
| --- | --- |
| `--tools ""` | Switches off everything Claude Code can do itself, such as running commands and reading files |
| `--strict-mcp-config` | Leaves out every other server that you have connected to Claude Code |
| `--mcp-config pennywhere.json` | Connects Pennywhere |
| `--allowedTools "mcp__pennywhere"` | Lets it ask Pennywhere without a question to you each time |

This is for the terminal. The Claude Code panel in VS Code has no place for this command.

## Rules worth knowing

- **What the AI reads leaves Pennywhere.** It goes to the company behind the AI model. For Claude Code that is Anthropic.
- **The start command matters.** Claude Code can run commands and read files. Without `--tools ""` it could read the database password in `backend/.env` and see everything. Pennywhere can't prevent that, because it happens outside of Pennywhere.
- The token is a Laravel token, not the key of an AI company. It is shown once, works for 90 days, and is stored only as a hash.
- A token opens nothing but these questions. The rest of the server accepts only the sign-in of the website.
- Making a token asks for your password. “Disconnect” ends it at once, and so do a password reset and a suspended account.
- An AI app can ask 60 questions a minute with a token.
- The app adds up all amounts, because an AI makes mistakes with sums. It can still put a right amount into a wrong sentence, so check what matters on the screen.
- Each answer names the day of your newest bank payment. ₹0 after it may only mean that a statement is not imported yet.

## Where it is in the code

| Part | File |
| --- | --- |
| The tools | `backend/app/Mcp/Tools/`. All extend `MoneyTool`, which checks the user |
| What the AI is told about them | `backend/app/Mcp/Servers/PennywhereServer.php` |
| Both ways in | `backend/routes/ai.php` |
| The command for the same computer | `backend/app/Console/Commands/ServeMcp.php` |
| Tokens | `backend/app/Services/Auth/AiConnectionService.php`, in the table `personal_access_tokens` |
| Screen | `frontend/src/features/ai/` |
| Package | `laravel/mcp` |

A new tool extends `MoneyTool` and is added to the list in `PennywhereServer`. It must return totals only.

## Questions you may be asked

**Do I need an API key?** Not for Pennywhere. Claude Code uses the account that you are signed in with there.

**Does another AI app work?** Yes, if it can connect to an MCP server with a token. Use the address and the token from the screen, and switch off its own tools.

**Can the AI change or delete something?** No. There is no tool for it.

**Why can't it list my payments?** Their texts hold names and UPI IDs of other people. Totals answer most questions without them.

**Why does the command ask for no password?** Whoever can start it on the server can read the database anyway.
