# Care+ Online Eldercare Nursing Management System

## Project Overview

Care+ is a comprehensive web-based eldercare nursing management system designed to connect house hosts, doctors, and nurses on a unified platform for efficient elderly healthcare management. This system addresses the growing need for digital solutions in eldercare by providing real-time health monitoring, appointment scheduling, emergency alerts, and comprehensive patient management.

## Features

### Core Functionality
- **User Management**: Role-based access control for Admins, Doctors, Nurses, and House Hosts
- **Patient Management**: Complete patient profiles with medical history, medications, and allergies
- **Appointment Scheduling**: Easy booking system for doctor and nurse consultations
- **Real-time Health Monitoring**: Live updates of patient vital signs and health status
- **Emergency Alert System**: Instant notifications to healthcare providers and family members
- **Digital Prescription Management**: Electronic prescription and medical report handling
- **Visit Tracking**: Check-in/check-out system for healthcare provider visits
- **Payment Management**: Secure online payment processing with transparent pricing
- **Notification System**: Real-time alerts via email and SMS

### User Roles

#### Admin
- Manage all user accounts and system settings
- View comprehensive system reports and analytics
- Monitor emergency alerts and system performance
- Manage payments and billing

#### Doctor
- View and manage patient appointments
- Access patient medical history and records
- Create digital prescriptions and treatment plans
- Respond to emergency alerts

#### Nurse
- Manage scheduled patient visits
- Update real-time health data during visits
- Track visit progress with check-in/check-out system
- Monitor patient vital signs

#### House Host
- Add and manage elderly family members
- Schedule doctor and nurse appointments
- View patient health updates and medical reports
- Make secure payments for services
- Trigger emergency alerts when needed

## Technology Stack

### Frontend
- **HTML5** - Modern web markup
- **CSS3** - Custom styling with CSS Grid and Flexbox
- **Bootstrap 5** - Responsive UI framework
- **JavaScript (ES6+)** - Interactive functionality
- **Font Awesome** - Icon library
- **SweetAlert2** - Enhanced alert dialogs
- **AOS** - Scroll animations

### Backend
- **PHP 8.0+** - Server-side scripting
- **MySQL 8.0+** - Database management
- **Session Management** - User authentication and authorization

### External Services
- **Chart.js** - Data visualization
- **Responsive Design** - Mobile and desktop compatibility

## Installation Guide

### Prerequisites
- **Web Server**: Apache or Nginx
- **PHP**: Version 8.0 or higher
- **MySQL**: Version 8.0 or higher
- **Browser**: Modern web browser with JavaScript enabled

### Step-by-Step Installation

1. **Download/Clone the Project**
   ```bash
   git clone https://github.com/yourusername/careplus.git
   cd careplus
   ```

2. **Setup Web Server**
   - Copy project files to your web server directory (htdocs for XAMPP, www for WAMP)
   - Ensure PHP and MySQL services are running

3. **Database Configuration**
   - Open `config/database.php`
   - Update database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     define('DB_NAME', 'careplus_db');
     ```

4. **Initialize Database**
   - Run the setup script by visiting: `http://your-domain/setup.php`
   - This will create all necessary tables and sample data
   - Follow the on-screen instructions

5. **File Permissions**
   - Ensure web server has read/write permissions to the project directory
   - Set appropriate permissions for uploaded files (if any)

6. **Access the Application**
   - Visit: `http://your-domain/index.php`
   - Use demo credentials provided by the setup script

## Demo Credentials

After running the setup script, you can use these credentials to test the system:

- **Admin**: admin@careplus.com / password
- **Doctor**: drsmith@careplus.com / password  
- **Nurse**: nursejane@careplus.com / password
- **Host**: alice@careplus.com / password

## Project Structure

```
careplus/
├── assets/
│   ├── css/
│   │   └── style.css          # Custom CSS styles
│   └── js/
│       └── main.js            # JavaScript functionality
├── auth/
│   ├── login.php              # User login page
│   ├── register.php           # User registration
│   └── logout.php             # Session termination
├── api/
│   ├── emergency_alert.php    # Emergency alert handling
│   ├── check_session.php      # Session validation
│   ├── get_notifications.php  # Notification retrieval
│   └── search.php             # Search functionality
├── config/
│   └── database.php           # Database configuration
├── database/
│   └── schema.sql             # Database schema
├── host/
│   └── patients.php           # Host patient management
├── doctor/                    # Doctor-specific pages
├── nurse/                     # Nurse-specific pages  
├── admin/                     # Admin panel pages
├── index.php                  # Homepage
├── dashboard.php              # Main dashboard
├── setup.php                  # Database setup script
└── README.md                  # This file
```

## Key Features Explained

### 1. Emergency Alert System
- One-click emergency button available on all pages
- Automatic notification to relevant healthcare providers
- GPS location capture (if available)
- Integration with local emergency services

### 2. Real-time Health Monitoring
- Nurses can update patient vitals during visits
- Instant visibility to doctors and family members
- Historical health data tracking
- Critical condition alerts

### 3. Appointment Management
- Symptom-based doctor selection
- Automated reminders and confirmations
- Rescheduling and cancellation options
- Provider availability tracking

### 4. Visit Tracking
- Three-stage visit process: Check-in → Patient Checked → Check-out
- Real-time location and time tracking
- Service accountability and transparency
- Visit notes and observations

### 5. Payment System
- Transparent pricing based on service type
- Secure online payment processing
- Digital receipts and transaction history
- Monthly billing and package options

## Security Features

- **Role-based Access Control**: Users can only access features relevant to their role
- **Session Management**: Secure user authentication and session handling
- **Data Validation**: Input sanitization and validation on all forms
- **SQL Injection Prevention**: Prepared statements for all database queries
- **Password Security**: Bcrypt hashing for password storage
- **CSRF Protection**: Token-based form submission protection

## Responsive Design

The system is fully responsive and works seamlessly across:
- **Desktop Computers** (1200px and above)
- **Tablets** (768px to 1199px)
- **Mobile Phones** (below 768px)

## Browser Compatibility

- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+
- Internet Explorer 11+ (with limited features)

## Development Team

**Group IIT19 - Uva Wellassa University**

- **M.A.A.Ahamed** (UWU/IIT/22/56) - iit22056@std.uwu.ac.lk
- **D.T.Ukwatta** (UWU/IIT/22/22) - iit22022@std.uwu.ac.lk  
- **P.D.S.H.K.Gunathilaka** (UWU/IIT/22/17) - iit22017@std.uwu.ac.lk
- **H.K.N.Wickramarathna** (UWU/IIT/22/23) - iit22023@std.uwu.ac.lk

### Supervisors
- **Ms. S.D.H.S.Wickramarathne** - harshani@uwu.ac.lk
- **Ms. R.W.V.N.Damsewni Rajapaksha** - damsewni@gmail.com

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/new-feature`)
3. Commit your changes (`git commit -am 'Add new feature'`)
4. Push to the branch (`git push origin feature/new-feature`)
5. Create a Pull Request

## License

This project is developed as part of the IIT271-2 Project I course requirement for the Bachelor of Science (Hons) in Industrial Information Technology degree at Uva Wellassa University.

## Support

For support, please contact:
- **Email**: harshani@uwu.ac.lk
- **Phone**: +94 71 887 3073

## Acknowledgments

- Uva Wellassa University - Department of Computer Science and Informatics
- Faculty of Applied Sciences
- All healthcare professionals who provided insights for this project
- Bootstrap, Font Awesome, and other open-source libraries used

## Future Enhancements

- Mobile application development
- Integration with wearable health devices
- Telemedicine video consultation
- AI-powered health analytics
- Multi-language support
- Advanced reporting and analytics
- Integration with hospital management systems

---

**Care+ - Connecting Families, Healthcare Providers, and Patients for Better Elderly Care**
