# Login and accounts API

For the React pages. `docs/backend-setup.md` explains how to run the API.

## Connect React to the API

Let Vite pass `/api` requests on to PHP. The browser then sees one website, so the login cookie works without extra settings. In `vite.config.js`:

```js
server: { proxy: { '/api': 'http://127.0.0.1:8000' } }
```

Call the API with short paths such as `/api/auth/login`, never `http://127.0.0.1:8000/...`.

## The CSRF token

1. When the app opens, call `GET /api/auth/session`. It returns `user` (or `null`) and `csrf_token`.
2. Send that token in an `X-CSRF-Token` header with every `POST` and `PATCH`.
3. The token **changes** after register, login, logout and password change. Each of those answers contains the new one; replace the old one with it.

Keep the token in memory, not in `localStorage`. The login cookie is handled by the browser and cannot be read from JavaScript.

```js
const response = await fetch('/api/auth/login', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
  body: JSON.stringify({ email, password }),
});
```

## Endpoints

| Method and path | Who | Send | Returns |
|---|---|---|---|
| `GET /api/auth/session` | Everyone | | `user`, `csrf_token` |
| `POST /api/auth/register` | Everyone | `full_name`, `email`, `password`, optional `phone` | 201, logged in as a citizen |
| `POST /api/auth/login` | Everyone | `email`, `password` | `user`, `csrf_token` |
| `POST /api/auth/logout` | Everyone | | `user: null`, `csrf_token` |
| `POST /api/auth/password/forgot` | Everyone | `email` | `message` (always the same) |
| `POST /api/auth/password/reset` | Everyone | `token`, `password` | `message`; not logged in |
| `POST /api/auth/password/change` | Logged in | `current_password`, `new_password` | `user`, new `csrf_token` |
| `GET /api/admin/staff` | Admin | | All staff accounts |
| `POST /api/admin/staff` | Admin | `full_name`, `email`, `password`, `ward_id`, optional `phone`, `department_id` | 201, the new account |
| `PATCH /api/admin/staff/{id}` | Admin | Any of `ward_id`, `department_id`, `is_active` | The updated account |

A user looks like this; `role` is `citizen`, `staff` or `admin`:

```json
{"id": 7, "full_name": "Ram Staff", "email": "ram@example.com", "phone": null,
 "role": "staff", "ward_id": 2, "department_id": 1, "is_active": true}
```

## Forgotten and changed passwords

**Forgot password.** A page with one email field sends `POST /api/auth/password/forgot`. Show the returned `message` whatever the email was: the answer is the same for every email, so nobody can use the form to find out who has an account.

The email contains a link to `FRONTEND_ORIGIN/reset-password?token=...` (64 letters and digits). It works once, for 30 minutes. Asking again makes the older link stop working.

**Reset page** (`/reset-password`). Read `token` from the address, then remove it from the address bar with `history.replaceState`, so it isn't left in the browser history. Ask for the new password twice, check they match in React, and send `token` and `password`. On success, send the user to the login page with the returned `message`. Every device that was logged in to the account is logged out, and the 15-minute lockout ends.

**Change password** (account settings, logged in). Send `current_password` and `new_password`. The user stays logged in on this device; every other device is logged out. Replace the CSRF token with the new one in the answer. A wrong current password comes back as a 422 with `error.fields.current_password`. Five wrong tries cause the same 15-minute lockout as login.

**Testing without email.** On your own PC, `MAIL_DRIVER=log` writes each email to `backend/storage/mail.log` instead of sending it. Copy the link from there. Real sending will be added before launch.

## Errors to handle

| Status | `error.code` | Meaning |
|---|---|---|
| 401 | `login_required` | Not logged in, logged out after 2 hours without activity, or the password was changed on another device |
| 401 | `invalid_credentials` | Wrong email or password |
| 400 | `invalid_reset_token` | The reset link is wrong, expired or used; offer to send a new one |
| 403 | `forbidden` | Logged in, but with the wrong role |
| 403 | `invalid_csrf_token` | Get a new token from `/api/auth/session` and try again |
| 403 | `account_disabled` | An administrator deactivated the account |
| 409 | `email_taken` | The email already has an account |
| 422 | `validation_failed` | Show each message in `error.fields` next to its input |
| 429 | `too_many_attempts` | Five failed logins or wrong current passwords (wait 15 minutes), or too many reset emails from one address (wait an hour) |

Hiding a button in React is only for appearance. The real protection is the list of roles beside each route in `backend/routes/api.php`.
