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
3. The token **changes** after register, login and logout. Each of those answers contains the new one; replace the old one with it.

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
| `GET /api/admin/staff` | Admin | | All staff accounts |
| `POST /api/admin/staff` | Admin | `full_name`, `email`, `password`, `ward_id`, optional `phone`, `department_id` | 201, the new account |
| `PATCH /api/admin/staff/{id}` | Admin | Any of `ward_id`, `department_id`, `is_active` | The updated account |

A user looks like this; `role` is `citizen`, `staff` or `admin`:

```json
{"id": 7, "full_name": "Ram Staff", "email": "ram@example.com", "phone": null,
 "role": "staff", "ward_id": 2, "department_id": 1, "is_active": true}
```

## Errors to handle

| Status | `error.code` | Meaning |
|---|---|---|
| 401 | `login_required` | Not logged in, or logged out after 2 hours without activity |
| 401 | `invalid_credentials` | Wrong email or password |
| 403 | `forbidden` | Logged in, but with the wrong role |
| 403 | `invalid_csrf_token` | Get a new token from `/api/auth/session` and try again |
| 403 | `account_disabled` | An administrator deactivated the account |
| 409 | `email_taken` | The email already has an account |
| 422 | `validation_failed` | Show each message in `error.fields` next to its input |
| 429 | `too_many_attempts` | Five failed logins; wait 15 minutes |

Hiding a button in React is only for appearance. The real protection is the list of roles beside each route in `backend/routes/api.php`.
