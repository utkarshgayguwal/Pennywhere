# AI apps

**In one sentence:** an AI app of your own, such as opencode, can ask Pennywhere for your totals and answer questions about your money, but it can't see single payments or change anything.

## Example

You ask opencode “how much more did I spend on food than last month?”.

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

It never gets single payments, shops, people, account numbers or UPI IDs. It does get the names of your categories, so a category that you named after a person shows that name.

## Two ways to connect

| | On the same computer | With a token |
| --- | --- | --- |
| How | opencode starts `php artisan app:mcp` itself | opencode calls the address `/mcp` of the server |
| Must Pennywhere be running? | No, only MySQL | Yes |
| How it knows you | Your email is in the settings | By the token |
| For whom | Whoever runs the server | Any user |

Both use the settings below in a file `opencode.json`. They are for opencode version 1. **Put the file in a new, empty folder and start opencode there**, not in the project.

**With a token:** open “AI apps” in the settings of Pennywhere, connect one, and copy the settings it shows.

**On the same computer:** fill in the path and your email.

```json
{
  "$schema": "https://opencode.ai/config.json",
  "permission": { "*": "deny", "pennywhere_*": "allow" },
  "mcp": {
    "pennywhere": {
      "type": "local",
      "command": ["php", "/full/path/to/backend/artisan", "app:mcp", "you@example.com"]
    }
  }
}
```

`opencode mcp list` in that folder shows whether it is connected.

## Rules worth knowing

- **What the AI reads leaves Pennywhere.** It goes to the company behind the AI model, unless the model runs on your own computer.
- **The “permission” line matters.** opencode can run commands and read files. Without this line it could read the database password in `backend/.env` and see everything. Pennywhere can't prevent that, because it happens outside of Pennywhere.
- The token is a Laravel token, not the key of an AI company. It is shown once, works for 90 days, and is stored only as a hash.
- A token opens nothing but these five questions. The rest of the server accepts only the sign-in of the website.
- Making a token asks for your password. “Disconnect” ends it at once, and so do a password reset and a suspended account.
- An AI app can ask 60 questions a minute with a token.
- The app adds up all amounts, because an AI makes mistakes with sums. It can still put a right amount into a wrong sentence, so check what matters on the screen.
- Each answer names the day of your newest bank payment. ₹0 after it may only mean that a statement is not imported yet.

## Where it is in the code

| Part | File |
| --- | --- |
| The five tools | `backend/app/Mcp/Tools/`. All extend `MoneyTool`, which checks the user |
| What the AI is told about them | `backend/app/Mcp/Servers/PennywhereServer.php` |
| Both ways in | `backend/routes/ai.php` |
| The command for the same computer | `backend/app/Console/Commands/ServeMcp.php` |
| Tokens | `backend/app/Services/Auth/AiConnectionService.php`, in the table `personal_access_tokens` |
| Screen | `frontend/src/features/ai/` |
| Package | `laravel/mcp` |

A new tool extends `MoneyTool` and is added to the list in `PennywhereServer`. It must return totals only.

## Questions you may be asked

**Do I need an API key?** Not for Pennywhere. The AI app needs a model, and that can need a key or a subscription of its own.

**Can the AI change or delete something?** No. There is no tool for it.

**Why can't it list my payments?** Their texts hold names and UPI IDs of other people. Totals answer most questions without them.

**Why does the command ask for no password?** Whoever can start it on the server can read the database anyway.
