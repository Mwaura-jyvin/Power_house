# Power House Contribution Management System

A comprehensive web-based system for managing member contributions, built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

### Admin Dashboard
- Complete member registration and management
- Record and track contributions
- Generate detailed reports and statements
- Manage system notifications and announcements
- Receipt generation and management
- System settings configuration
- Role-based access control

### Member Portal
- Secure member login
- View contribution history and balance
- Download receipts for payments
- View personal statements
- Profile management
- View announcements and notifications

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Modern web browser

## Installation

### 1. Database Setup

1. Create a MySQL database named `powerhouse_db`
2. Import the database schema:
   ```sql
   mysql -u your_username -p powerhouse_db < database.sql
   ```

### 2. Configuration

1. Edit `includes/config.php` and update the database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   define('DB_NAME', 'powerhouse_db');
   ```

2. Update the site URL:
   ```php
   define('SITE_URL', 'http://your-domain.com/powerhouse');
   ```

### 3. File Permissions

Ensure the following directories are writable:
- `assets/uploads/` (for file uploads)
- `includes/` (for session management)

### 4. Web Server Configuration

#### Apache
Create a `.htaccess` file in the root directory:
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^([^?]*)$ index.php [NC,L,QSA]

# Security headers
Header always set X-Frame-Options DENY
Header always set X-Content-Type-Options nosniff
Header always set X-XSS-Protection "1; mode=block"
Header always set Referrer-Policy "strict-origin-when-cross-origin"
```

#### Nginx
Add to your server configuration:
```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}

# Security headers
add_header X-Frame-Options DENY;
add_header X-Content-Type-Options nosniff;
add_header X-XSS-Protection "1; mode=block";
add_header Referrer-Policy "strict-origin-when-cross-origin";
```

## Default Login Credentials

After installation, you can log in with:
- **Username**: admin
- **Password**: password (default password hash in database.sql)

**Important**: Change the default password immediately after first login!

## Directory Structure

```
powerhouse/
├── admin/              # Admin dashboard files
├── member/             # Member portal files
├── includes/           # Configuration and common files
├── css/               # Stylesheets
├── js/                # JavaScript files
├── php/               # PHP utility files
├── assets/            # Static assets and uploads
├── database.sql       # Database schema
├── index.php          # Main entry point
├── login.php          # Login page
└── logout.php         # Logout script
```

## Key Features Explained

### Security Features
- Password hashing using PHP's `password_hash()`
- CSRF protection for all forms
- Input sanitization and validation
- Session management with database storage
- Role-based access control

### Member Management
- Complete member profiles with contact information
- Member status management (active/inactive)
- Username and email uniqueness validation
- Secure password requirements

### Contribution Management
- Multiple contribution types support
- Various payment methods (cash, bank transfer, mobile money, etc.)
- Automatic receipt generation
- Contribution status tracking
- Notes and reference numbers support

### Reporting
- Individual member statements
- Total contribution summaries
- Monthly and yearly reports
- Receipt downloads
- Export functionality

### Responsive Design
- Mobile-friendly interface
- Print-optimized receipts
- Cross-browser compatibility
- Modern UI with CSS Grid and Flexbox

## Customization

### Adding New Contribution Types
1. Go to Admin → Settings → Contribution Types
2. Add new types with descriptions and target amounts

### Modifying Email Templates
- Edit notification templates in the admin panel
- Customize receipt layouts in `member/receipt.php`

### Changing Site Branding
- Update site name in `includes/config.php`
- Modify logos and colors in `css/style.css`
- Replace favicon in `assets/`

## Maintenance

### Regular Tasks
1. **Backup Database**: Regular MySQL backups
2. **Update Dependencies**: Keep PHP and MySQL updated
3. **Monitor Logs**: Check error logs regularly
4. **Security Updates**: Apply security patches promptly

### Performance Optimization
- Enable PHP OPcache for better performance
- Optimize MySQL queries for large datasets
- Use CDN for static assets if needed
- Enable GZIP compression

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config.php`
   - Ensure MySQL service is running
   - Verify database exists and user has permissions

2. **Session Issues**
   - Check PHP session configuration
   - Ensure session directory is writable
   - Clear browser cookies

3. **File Upload Errors**
   - Verify `uploads/` directory permissions
   - Check PHP `upload_max_filesize` setting
   - Ensure disk space is available

4. **CSS/JS Not Loading**
   - Check file paths in HTML
   - Verify web server is serving static files
   - Clear browser cache

### Getting Help
- Check the error logs for detailed error messages
- Ensure all file permissions are set correctly
- Verify PHP extensions are installed (PDO, MySQL)

## License

This project is developed for Power House organization. All rights reserved.

## Support

For technical support or questions about this system, please contact the development team.

---

**Installation Date**: <?php echo date('Y-m-d'); ?>
**Version**: 1.0.0
**Developed for**: Power House
