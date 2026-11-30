# Authentication and organization access API

All endpoints are under `/api`. Authentication uses Laravel Sanctum bearer tokens.
Email verification and password-reset endpoints are intentionally not provided.

## Authentication

### Register

`POST /api/register`

```json
{
  "name": "Alex User",
  "email": "alex@example.com",
  "password": "use-a-strong-password",
  "password_confirmation": "use-a-strong-password",
  "device_name": "Web browser"
}
```

Returns `201` with the user and a one-time plaintext bearer token. Registration does
not accept roles or organization IDs: new users are not automatically assigned to
an organization.

### Login

`POST /api/login`

```json
{
  "email": "alex@example.com",
  "password": "use-a-strong-password",
  "device_name": "Web browser"
}
```

Returns the user and a new bearer token. Invalid credentials return `401`.
Registration and login are limited to 10 attempts per minute per IP address.

Send the token on protected requests:

```http
Authorization: Bearer <token>
```

### Current user and tokens

- `GET /api/user` returns the authenticated user.
- `GET /api/tokens` lists the authenticated user's token metadata (never token secrets).
- `POST /api/logout` revokes the token used for the current request.
- `DELETE /api/tokens/{tokenId}` revokes one of the authenticated user's tokens.
- `DELETE /api/tokens` revokes all of the authenticated user's tokens.

## Organization access

- `GET /api/organizations` lists active organizations where the user has an active
  membership. A super-admin sees all active organizations.
- `GET /api/organizations/{organization}` requires an active membership. A
  super-admin can access any organization.

Organization-specific permission checks use Spatie roles and permissions with the
organization ID as the team context. Public registration cannot create memberships
or grant roles; provision memberships through trusted application administration.

## Roles and super-admin bootstrap

Run `php artisan db:seed` to seed shared permissions, the global `Super Admin`
role, and `Organization Admin`, `Editor`, and `Member` roles for existing
organizations. The organization roles are team-scoped. Team context `0` is
reserved for global super-admin assignments.

To create or promote the initial super-admin during seeding, set
`SUPER_ADMIN_EMAIL` and `SUPER_ADMIN_PASSWORD` in the deployment environment.
The password must be at least 12 characters. `SUPER_ADMIN_NAME` is optional.
Existing accounts are not renamed or have their passwords changed by the seeder.
Do not expose super-admin assignment through public registration or client input.
