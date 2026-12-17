# Database design

```mermaid
erDiagram
    departments ||--o{ complaint_categories : handles
    departments ||--o{ users : employs
    departments ||--o{ complaints : "is responsible for"
    departments ||--o{ complaint_assignments : receives
    wards ||--o{ users : "has staff"
    wards ||--o{ complaints : "is responsible for"
    wards ||--o{ complaint_assignments : receives
    users ||--o{ complaints : submits
    users ||--o{ complaint_images : uploads
    users ||--o{ complaint_history : acts
    users ||--o{ complaint_assignments : "assigns / is assigned"
    users ||--o{ password_resets : requests
    complaint_categories ||--o{ complaints : classifies
    complaints ||--o{ complaint_images : has
    complaints ||--o{ complaint_history : records
    complaints ||--o{ complaint_assignments : "routed through"
```

`||--o{` means one-to-many: one ward has many complaints, each complaint has one ward.
The column definitions are in `database/migrations/`.

## Why it is built this way

- **Categories are a table, not an ENUM.** An administrator can add one without changing the schema, and each category points at the department that handles it.
- **Statuses are an ENUM.** The lifecycle is fixed and the code depends on it, so the database rejects any other value.
- **`complaints.ward_id` and `complaint_assignments` both exist.** The first answers "who has it now?" quickly. The second keeps every earlier owner and the reason for each move, which is how a reassigned complaint stays tracked.
- **Images are files, not database blobs.** The database stores only the path.
- **Foreign keys have no `ON DELETE CASCADE`.** Deleting a user must not erase complaints. Set `users.is_active = 0` instead. The one exception is `password_resets`: those rows are only short-lived links, so they go with the user.
- **`(ward_id, status)` is indexed** because the staff queue filters on exactly those two columns.
- **`password_resets` stores a hash of each link's token, not the token.** Someone who reads the table still can't reset a password. Each link expires after 30 minutes and works once.
- **`users.session_version` goes up when the password changes.** Every login remembers the number it started with, so logins on other devices end at once.
- **`login_attempts` stands alone.** It counts failed logins to slow down password guessing, including for emails that have no account, so it cannot point at `users`.

## Decisions for the team to confirm

1. The system serves **one municipality**, so `ward_number` is unique. Serving several needs a `municipalities` table.
2. Severity is `low`, `medium` or `high`.
3. Reopening is an action in the history, not a sixth status. Proposed: a reopened complaint returns to `in_progress`.
4. The "staff must have a ward" rule is enforced in PHP (`StaffController`), not by the database.
