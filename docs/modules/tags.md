# Tags

**In one sentence:** a tag is your own label on payments of any category, so that you can see what one thing cost altogether.

## Example

A trip to Goa has a hotel (₹4,000, Travel), meals (₹1,500, Food) and a boat ride paid in cash (₹300, Entertainment). No single category shows the trip. You give all three the tag “Goa trip”, and the Tags screen says ₹5,800, divided by category.

## How it works

1. On the Transactions screen, choose “Add tag” under a payment. Or tick several payments and use “Add tags”.
2. Tick a tag you already have, or type a new one. A tag exists as soon as you use it; there is nothing to set up first.
3. The Tags screen shows for each tag what was spent, how many payments it has, between which dates, and in which categories.
4. Click a tag to see its payments. The Transactions screen also has a filter for tags.

## Category or tag?

| | Category | Tag |
| --- | --- | --- |
| Says | What it was for | What it belonged to |
| How many per payment | One, unless you split it | Up to 20, or none |
| Used in | Dashboard, budgets, ledger | The Tags screen and the filter |

## Rules worth knowing

- **Only spending is added up.** A transfer or an investment can have a tag, but adds nothing to what was spent.
- **Refunds are taken off.** When a tagged UPI payment is refunded in full to the same account, the refund gets the same tags by itself. You can also tag other money that came back, if its category is a spending one.
- **A split payment** is tagged as a whole. Its parts show under their own categories.
- **Several at once only adds.** Tagging ticked payments never takes a tag away. Changing one payment sets exactly what you ticked.
- **Both sides of a transfer share their tags**, because they share one ledger entry. The same goes for your own entry and the bank row it was joined with. Undoing either leaves the tags on both.
- **Allowed in a closed month**, because a tag changes no amount.
- “Goa trip” and “goa trip” are the same tag.
- Deleting a tag only takes the label off. The payments stay.
- A payment with two tags counts in both, so the tags don't add up to your total spending.

## Where it is in the code

| Part | File |
| --- | --- |
| Setting tags and adding up | `backend/app/Services/Tags/TagService.php` |
| Tags that move along when entries are joined or parted | `takeTagsOf()` in `backend/app/Models/JournalEntry.php` |
| Screen and dialog | `frontend/src/features/tags/` |
| Tables | `tags` (the names), `journal_entry_tag` (which entry has which tag) |

## Questions you may be asked

**Why not make “Goa trip” a category?** Then the hotel would no longer count as Travel, nor the meals as Food, and your budgets would be wrong that month. A tag leaves the category alone.
