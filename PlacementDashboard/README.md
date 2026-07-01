# Placement Dashboard

A comprehensive student placement management system with features for tracking students across different years and classes.

## Features

### Student Management
- Add, edit, and delete students
- Track academic performance (marks, CGPA)
- Assign students to classes and domains
- Categorize students by year (FY, SY, TY, DSY, Final Year)

### Class Management
- Create and manage classes
- Define next class relationships for promotion
- Track student count per class

### Domain Management
- Create and manage placement domains
- Assign students to specific domains

### Promotion System
- Promote students from one year to another with a single click
- Define class progression paths

## New Features Added

### Year Input Field
- Added year selection dropdown in student management with options:
  - FY (First Year)
  - SY (Second Year)
  - TY (Third Year)
  - DSY (Diploma Second Year)
  - Final Year

### Class Progression
- Added "Next Class" field in class management
- Allows defining progression paths for classes
- Helps with automatic student promotion

### Student Promotion
- Added promotion section in settings
- Promote all students from one year to another
- Simple interface for bulk student year updates

## Database Structure

The system uses a MySQL database with the following tables:

- `users` - Authentication
- `classes` - Academic classes with next class relationships
- `domains` - Placement domains
- `students` - Student information and academic records

## Installation

1. Set up a MySQL database
2. Run `database_setup.sql` to create tables and sample data
3. Update `config.php` with your database credentials
4. Access the system through your web browser

## Usage

1. Log in with default credentials (admin/admin123)
2. Add classes and domains as needed
3. Add students and assign them to classes and domains
4. Use the promotion feature to advance students to the next year

## Migration

If you're upgrading from an earlier version, run `database_migration.sql` to update your database schema.

## System Requirements

- **Web Server**: Apache/Nginx with PHP support
- **PHP**: Version 7.4 or higher
- **Database**: MySQL 5.7+ or MariaDB 10.2+
- **Browser**: Modern web browser with JavaScript enabled

## Installation Steps

### 1. Download and Extract Files

1. Download the Placement Dashboard files
2. Extract all files to your web server directory:
   - For XAMPP: `C:\xampp\htdocs\PlacementDashboard\`
   - For WAMP: `C:\wamp\www\PlacementDashboard\`
   - For LAMP: `/var/www/html/PlacementDashboard/`

### 2. Database Setup

1. **Start your web server and database server**
   - For XAMPP: Start Apache and MySQL from XAMPP Control Panel
   - For WAMP: Start all services from WAMP server
   - For LAMP: Ensure Apache and MySQL are running

2. **Create Database**
   - Open phpMyAdmin (usually at http://localhost/phpmyadmin)
   - Create a new database named `placement_dashboard`
   - Import the SQL file: `database_setup.sql`
   - Or copy and paste the SQL content from `database_setup.sql` and execute it

3. **Configure Database Connection**
   - Open `config.php` file
   - Update database credentials if needed:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USERNAME', 'root');
     define('DB_PASSWORD', ''); // Set your MySQL password if any
     define('DB_NAME', 'placement_dashboard');
     ```

### 3. File Permissions (Linux/Mac only)

```bash
chmod 755 /path/to/PlacementDashboard
chmod 644 /path/to/PlacementDashboard/*.php
chmod 644 /path/to/PlacementDashboard/includes/*.php
chmod 644 /path/to/PlacementDashboard/api/*.php
```

### 4. Access the Application

1. Open your web browser
2. Navigate to: `http://localhost/PlacementDashboard/`
3. You should see the login page

### 5. Default Login Credentials

- **Username**: `admin`
- **Password**: `admin123`

**⚠️ Important**: Change the default password after first login!

## File Structure

```
PlacementDashboard/
├── index.php              # Login page
├── dashboard.php           # Main dashboard
├── students.php            # Student management
├── settings.php            # System settings
├── filters.php             # Advanced filters
├── logout.php              # Logout handler
├── config.php              # Configuration file
├── database.php            # Database connection class
├── auth.php                # Authentication handler
├── database_setup.sql      # Database schema
├── includes/
│   ├── header.php          # Common header
│   ├── footer.php          # Common footer
│   └── nav.php             # Navigation menu
├── api/
│   └── index.php           # API endpoints
└── README.md               # This file
```

## Features

### 1. **Dashboard**
- Student analytics with charts
- CGPA trends and distributions
- Class and domain statistics
- Recent student listings

### 2. **Student Management**
- Add new students
- Edit existing student information
- Delete students with confirmation
- Search and filter students

### 3. **Advanced Filters**
- Filter by name, PRN, class, year, domain
- CGPA range filtering
- Marks range filtering (10th/12th)
- Export filtered results

### 4. **Settings**
- Manage classes (add/delete)
- Manage domains (add/delete)
- System information display

### 5. **Security Features**
- Session-based authentication
- SQL injection protection (prepared statements)
- Input validation and sanitization

## Usage Guide

### Adding Students

1. Go to **Students** page
2. Fill in the student form with required information
3. Click **Add Student**
4. Student will appear in the list below

### Managing Classes and Domains

1. Go to **Settings** page
2. Add new classes or domains using the respective forms
3. Delete existing ones (only if not in use by students)

### Using Filters

1. Go to **Filters** page
2. Set desired filter criteria
3. Click **Apply Filters** to see results
4. Export results if needed

### Dashboard Analytics

- View real-time statistics on the dashboard
- Charts show:
  - Domain distribution (pie chart)
  - Class distribution (bar chart)
  - CGPA trends by year (line chart)
  - Year-wise student distribution (doughnut chart)

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check if MySQL is running
   - Verify database credentials in `config.php`
   - Ensure database `placement_dashboard` exists

2. **Login Issues**
   - Use default credentials: admin/admin123
   - Check if users table has the admin user

3. **Permission Errors**
   - Ensure web server has read access to all files
   - Check file permissions (755 for directories, 644 for files)

4. **Charts Not Loading**
   - Check internet connection (Chart.js loads from CDN)
   - Ensure JavaScript is enabled in browser

### Getting Help

If you encounter issues:

1. Check browser console for JavaScript errors
2. Check web server error logs
3. Verify all files are uploaded correctly
4. Ensure database is properly set up

## Security Recommendations

1. **Change Default Password**
   - Login with admin/admin123
   - Change password immediately

2. **Database Security**
   - Use strong database passwords
   - Don't use 'root' user in production

3. **File Permissions**
   - Set proper file permissions
   - Don't make files executable unless needed

4. **Regular Backups**
   - Backup database regularly
   - Keep backup of application files

## Customization

### Adding New Fields

1. Modify database schema in `students` table
2. Update forms in `students.php`
3. Update display logic in all relevant pages

### Styling Changes

- The application uses Tailwind CSS
- Modify styles in individual PHP files
- Custom styles are in `includes/header.php`

### Adding New Features

1. Create new PHP files for new pages
2. Add navigation links in `includes/nav.php`
3. Update authentication checks as needed

## Support

For technical support or feature requests, please refer to the system documentation or contact your system administrator.

---

**Version**: 1.0.0  
**Last Updated**: 2024  
**Compatible with**: PHP 7.4+, MySQL 5.7+
