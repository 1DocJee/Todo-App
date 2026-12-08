# Todo CRUD App

PHP REST API, MySQL database(XAMPP), and a plain HTML/CSS/JavaScript frontend.


## Setup (XAMPP, PHP 7.4 or newer)
1. Start Apache and MySQL in the XAMPP Control Panel.
2. In phpMyAdmin, create a database `todo app` and run`database sql` on it.
3. Copy `.en.example` to `.env`.
4. Run `C:\xampp\php\php.exe -S localhost:8000 -t public router.php` in the project folder.
5. Open http://localhost:8000

## API
| Method | Endpoint | Success |
|---|---|---|
| POST | /api/todos | 201 |
| GET | /api/todos (optional ?completed=true or false) | 200 |
| GET | /api/todos/:id | 200 |
| PATCH | /api/todos/:id | 200 |
| DELETE | /api/todos/:id | 204 |