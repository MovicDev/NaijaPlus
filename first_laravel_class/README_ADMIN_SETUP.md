Admin & Notifications setup

1. Environment variables (.env)

Set these in your `.env` file:

ADMIN_EMAIL=you@example.com
ADMIN_API_KEY=some-secure-random-string

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mail_username
MAIL_PASSWORD=your_mail_password
MAIL_FROM_ADDRESS=admin@example.com
MAIL_FROM_NAME="NaijaPulse Admin"

2. Create the SQLite file (if using sqlite):

On Windows cmd.exe:

copy nul database\database.sqlite

3. Run migrations:

php artisan migrate

4. Frontend admin key (Vite)

Create `first_vue_project\.env` with:

VITE_ADMIN_KEY=your-admin-api-key (same as ADMIN_API_KEY)

5. Start servers

- Laravel: php artisan serve
- Vue: npm run dev

6. Admin UI

Visit `http://localhost:5173/admin` (or the URL Vite uses) and the admin dashboard will load. The dashboard sends the `X-ADMIN-KEY` header using VITE_ADMIN_KEY.
