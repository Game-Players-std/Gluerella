# Global Online Learning Platform

A comprehensive learning management system (LMS) built with PHP/MySQL backend and responsive HTML/CSS/JavaScript frontend. Features multi-instructor courses, secure payment processing, progress tracking, and certificate generation.

## Features

### For Students
- 🔍 Browse and search thousands of courses
- 📚 Enroll in free and paid courses
- 📊 Track learning progress
- 🎥 Watch video lessons and read text content
- 📝 Take quizzes and assessments
- ⭐ Rate and review courses
- 🎓 Earn certificates upon completion
- 💳 Secure payment with Stripe

### For Instructors
- 📖 Create and publish courses
- 🎬 Upload video lessons (via S3/CloudFront or Vimeo)
- 📄 Add downloadable materials
- ❓ Create quizzes with multiple question types
- 📈 Track student enrollments and progress
- 💰 Monitor earnings and sales
- ⭐ View course ratings and reviews

### For Administrators
- 👥 Manage users (students, instructors)
- 📚 Moderate courses and content
- 💬 Review and approve course reviews
- 💵 View transaction history and reports
- 🔧 System configuration and settings

## Technology Stack

- **Backend**: PHP 7.4+ with PDO
- **Database**: MySQL 5.7+ / MariaDB 10.2+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **CSS Framework**: Bootstrap 5.3
- **Icons**: Font Awesome 6
- **Payment**: Stripe API
- **Video Hosting**: AWS S3 + CloudFront (or Vimeo)
- **Email**: PHPMailer with SMTP
- **Security**: CSRF protection, XSS prevention, prepared statements

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Composer
- Apache/Nginx web server
- SSL certificate (required for payments)

### Setup Steps

1. **Clone or download the project**
   ```bash
   cd /path/to/webroot
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Create database**
   ```bash
   mysql -u root -p
   CREATE DATABASE learning_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. **Import database schema**
   ```bash
   mysql -u root -p learning_platform < database/schema.sql
   ```

5. **Configure environment**
   ```bash
   cp .env.example .env
   # Edit .env with your credentials
   ```

6. **Set file permissions**
   ```bash
   chmod 755 uploads/ certificates/ logs/
   chmod 644 .env
   ```

7. **Configure web server**
   - Point document root to project directory
   - Enable mod_rewrite (Apache) or configure URL rewriting (Nginx)
   - Install SSL certificate

8. **Set up Stripe webhook**
   - Go to Stripe Dashboard → Developers → Webhooks
   - Add endpoint: `https://yourdomain.com/payment/webhook.php`
   - Select events: `checkout.session.completed`, `payment_intent.payment_failed`
   - Copy webhook secret to `.env`

## Configuration

### Environment Variables

Edit `.env` file with your credentials:

```env
# Database
DB_HOST=localhost
DB_NAME=learning_platform
DB_USER=your_db_user
DB_PASS=your_db_password

# Application
APP_URL=https://yourdomain.com

# Stripe
STRIPE_PUBLIC_KEY=pk_live_...
STRIPE_SECRET_KEY=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...

# Email (SMTP)
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your_email@gmail.com
SMTP_PASS=your_app_password

# reCAPTCHA (optional)
RECAPTCHA_SITE_KEY=your_site_key
RECAPTCHA_SECRET_KEY=your_secret_key
```

### Default Admin Account

After importing the database, you can login with:
- **Email**: admin@learningplatform.com
- **Password**: Admin@123

⚠️ **Change this password immediately after first login!**

## Security Features

- ✅ Password hashing with bcrypt
- ✅ CSRF token protection on all forms
- ✅ XSS prevention with output escaping
- ✅ SQL injection prevention with prepared statements
- ✅ HTTPS/TLS enforcement
- ✅ Secure session management
- ✅ File upload validation
- ✅ Rate limiting on login attempts
- ✅ Security headers (CSP, X-Frame-Options, etc.)

## File Structure

```
learning-platform/
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── main.js
│   └── images/
├── auth/
│   ├── register.php
│   ├── login.php
│   └── logout.php
├── config/
│   ├── config.php
│   └── database.php
├── courses/
│   ├── browse.php
│   ├── detail.php
│   └── enroll.php
├── student/
│   ├── dashboard.php
│   └── course-player.php
├── instructor/
│   ├── dashboard.php
│   ├── course-create.php
│   └── course-edit.php
├── admin/
│   ├── dashboard.php
│   ├── users.php
│   └── courses.php
├── payment/
│   ├── checkout.php
│   ├── webhook.php
│   └── success.php
├── certificates/
│   ├── generate.php
│   └── download.php
├── database/
│   └── schema.sql
├── includes/
│   ├── header.php
│   ├── footer.php
│   └── functions.php
├── uploads/
├── logs/
├── .htaccess
├── .env.example
├── composer.json
├── index.php
└── README.md
```

## API Integration

### Stripe Payment
- Uses Stripe Checkout for secure payments
- Webhook integration for payment confirmation
- Supports one-time payments and subscriptions

### Video Hosting
- **Option 1**: AWS S3 + CloudFront for scalable video delivery
- **Option 2**: Vimeo Pro/Business for embedded video player

### Email Service
- PHPMailer with SMTP for transactional emails
- Confirmation emails for registration and purchases
- Certificate delivery via email

## Development

### Adding New Features

1. Create new PHP files in appropriate directories
2. Use prepared statements for all database queries
3. Sanitize all user inputs with `sanitize()` function
4. Validate CSRF tokens on form submissions
5. Follow existing code structure and naming conventions

### Testing

- Test all user flows (registration, login, enrollment, payment)
- Verify security measures (SQL injection, XSS, CSRF)
- Test responsive design on mobile devices
- Use Stripe test mode for payment testing

## Deployment

### Production Checklist

- [ ] Change default admin password
- [ ] Update `.env` with production credentials
- [ ] Enable HTTPS/SSL certificate
- [ ] Set `display_errors = 0` in php.ini
- [ ] Configure Stripe live keys
- [ ] Set up automated backups
- [ ] Configure email service
- [ ] Test payment flow end-to-end
- [ ] Set up monitoring and logging
- [ ] Configure CDN for static assets

## Support

For issues and questions:
- Check the documentation
- Review security best practices
- Consult OWASP guidelines for web security

## License

This project is provided as-is for educational and commercial use.

## Credits

Built with:
- Bootstrap 5
- Font Awesome 6
- Stripe API
- PHPMailer
- AWS SDK (optional)
