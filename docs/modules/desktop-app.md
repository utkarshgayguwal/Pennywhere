# Desktop app

**In one sentence:** the same Pennywhere in its own window on Ubuntu, with its own books, that works without internet.

**Example:** you open Pennywhere from the apps menu and import a statement on a train without internet. You close the window, and nothing keeps running.

## How it works

1. The app's own code is in another project, `Pennywhere`, beside this one. It holds only the window, the start and stop of the server, backups and the installer.
2. When the installer is built, it takes the committed backend and website from this project. So a bug is fixed once, here, and reaches the desktop app with the next installer.
3. Opening the app starts two programs: the server, and the worker that reads statements. Closing the window stops both.
4. At each start it adds new tables and columns that a newer version needs. Before that, it saves a backup.

## Rules worth knowing

- It has its own database, `pennywhere_desktop`, and its own encryption key. Nothing is shared with the website: you create an account in it, and payments in one never show up in the other.
- MySQL has to run on the computer. The app says so if it doesn't.
- It opens at the sign-in page, without the landing page. “Keep me signed in” is ticked.
- Passkeys are left out. Use your password.
- Only programs on the same computer can reach it, at `http://localhost:8790`.
- Links in emails, and [AI apps](ai-apps.md), work only while the app is open.
- **File > Back up…** saves two files: the database, and the key that opens saved account numbers. You need both. Neither is encrypted, so keep them somewhere private.

## Where it is in the code

| Part | File |
| --- | --- |
| What differs on the screens | `frontend/src/lib/desktop.ts`, on when `VITE_DESKTOP=true` |
| Window, server, backups, installer | The `Pennywhere` project; start with its `README.md` |

## Questions you may be asked

**Why not SQLite, which needs no server?** SQLite has no exact decimals. ₹0.10 + ₹0.20 gives 0.30000000000000004 there, and the books must match the bank to the paisa.

**Is my data sent anywhere?** No. Only the two emails about your account leave the computer, through the mail service you set up.
