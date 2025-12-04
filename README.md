# Village Banking Management System (VBMS)

A complete banking management system for village communities built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

- **Authentication System**
  - Role-based access control (Admin, Treasurer, Member)
  - Secure login/logout
  - Password hashing

- **Dashboard**
  - Overview statistics
  - Recent activities

- **Members Management**
  - Add/delete members
  - Assign roles
  - Admin-only access

- **Savings Module**
  - Record savings
  - View savings history
  - Total savings by member/group

- **Loans Module**
  - Assign loans
  - Track loan status
  - Interest calculation

- **Repayments Module**
  - Record repayments
  - Automatic loan status updates
  - Balance tracking

- **Reminders Module**
  - Send notifications
  - Track reminder status

- **Reports System**
  - Export to Excel and PDF
  - Comprehensive financial reports

## Installation

1. Clone the repository to your web server directory
2. Import the database schema from `database/vbms_database.sql`
3. Configure database connection in `config/db.php`
4. Access the system through your web browser

## Default Users

- **Admin**: mkalunga / 123456
- **Treasurer**: amwila / 123456
- **Member**: jtembo / 123456

## Security

- Prepared statements for all database queries
- Password hashing with PHP's password_hash()
- Session management
- Role-based access control

## Technologies Used

- PHP 7+
- MySQL
- HTML5
- CSS3
- JavaScript (Vanilla)
