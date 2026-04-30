# 🚀 Freelance Services Marketplace

A complete web-based freelance services marketplace platform built with **HTML, CSS, PHP** and **MySQL**. This platform connects clients with freelancers, enabling service listing, browsing, ordering, and complete order lifecycle management.

---

## 📋 Table of Contents

- [Features](#-features)
- [Screenshots](#-screenshots)
- [Technologies Used](#-technologies-used)
- [Prerequisites](#-prerequisites)
- [Installation](#-installation)
- [Database Setup](#-database-setup)
- [Configuration](#-configuration)
- [Usage](#-usage)
- [User Roles](#-user-roles)
- [Key Features by Use Case](#-key-features-by-use-case)

---

## ✨ Features

### **Core Functionality**
- 👥 **User Management** - Registration, login, profile management with role-based access
- 🛍️ **Service Marketplace** - Browse, search, filter services with pagination
- 🛒 **Shopping Cart** - Add multiple services, manage cart, view totals
- 💳 **Checkout System** - 3-step checkout with file uploads and multiple payment methods
- 📦 **Order Management** - Complete order lifecycle from placement to completion
- 🔄 **Revision System** - Request and manage service revisions
- 📁 **File Management** - Upload requirements and deliverables
- ⭐ **Featured Services** - Highlight top services (max 3 per freelancer)

### **For Clients**
- Browse and search services
- Add services to cart
- Complete checkout with requirements
- Upload up to 3 requirement files per service
- Track order status
- Request revisions
- Mark orders as completed
- Cancel pending orders

### **For Freelancers**
- Create and manage services (3-step creation)
- Upload service images (1-3 per service)
- Manage service status and featured status
- View received orders
- Start working on orders
- Upload deliverables
- Accept/reject revision requests
- View statistics dashboard

---

## 📸 Screenshots



---

## 🛠️ Technologies Used

- **Backend:** PHP 7.4+ (Pure PHP, no frameworks)
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3, JavaScript (Vanilla)
- **Server:** Apache (XAMPP)
- **OOP:** Service class for cart management
- **Security:** Password hashing (bcrypt), PDO prepared statements

---

## 📦 Prerequisites

Before you begin, ensure you have the following installed:

- **XAMPP** (v3.3.0 or higher)
  - Download from: [https://www.apachefriends.org/](https://www.apachefriends.org/)
  - Includes: Apache, MySQL, PHP
- **Web Browser** (Chrome, Firefox, Edge, or Safari)
- **Text Editor** (VS Code, Sublime Text, or any IDE)

---

## 🚀 Installation

### **Step 1: Clone the Repository**

```bash
git clone https://github.com/yourusername/freelance-marketplace.git
```

### **Step 2: Move to XAMPP Directory**

Copy the project folder to your XAMPP `htdocs` directory:

**Windows:**
```bash
C:\xampp\htdocs\freelance-marketplace
```

**macOS:**
```bash
/Applications/XAMPP/htdocs/freelance-marketplace
```

**Linux:**
```bash
/opt/lampp/htdocs/freelance-marketplace
```

### **Step 3: Start XAMPP**

1. Open **XAMPP Control Panel**
2. Start **Apache** module
3. Start **MySQL** module

![XAMPP Control Panel](https://via.placeholder.com/600x200?text=XAMPP+Control+Panel)

---

## 🗄️ Database Setup

### **Step 1: Create Database**

1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **"New"** in the left sidebar
3. Enter database name: `freelance_marketplace`
4. Select collation: `utf8mb4_general_ci`
5. Click **"Create"**

### **Step 2: Import Database Schema**

1. Select the `freelance_marketplace` database
2. Click on the **"Import"** tab
3. Click **"Choose File"**
4. Navigate to your project folder and select: `dbschema_yourNumber.sql`
5. Click **"Go"** at the bottom
6. Wait for success message: "Import has been successfully finished"

### **Step 3: Verify Tables**

Check that these 6 tables were created:
- ✅ `users`
- ✅ `services`
- ✅ `orders`
- ✅ `revision_requests`
- ✅ `file_attachments`
- ✅ Sample data inserted (2 test users)

---

## ⚙️ Configuration

### **Database Connection**

Edit the file: `db.php.inc`

```php
<?php
// Database Configuration
define('DB_HOST', 'localhost');      // Usually 'localhost'
define('DB_NAME', 'freelance_marketplace');
define('DB_USER', 'root');           // Default XAMPP user
define('DB_PASS', '');               // Default XAMPP password (empty)
define('DB_CHARSET', 'utf8mb4');

// Create PDO connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
```

### **File Upload Permissions**

Ensure the `uploads` directory has write permissions:

**Windows (XAMPP):**
- Right-click `uploads` folder → Properties → Security
- Grant full control to users

**macOS/Linux:**
```bash
chmod -R 755 uploads/
```

---

## 💻 Usage

### **Access the Application**

Open your browser and navigate to:
```
http://localhost/freelance-marketplace/
```

### **Test Accounts**

Two test accounts are included in the database:

#### **Client Account**
- **Email:** `alice.client@example.com`
- **Password:** `Client@123`
- **Role:** Client

#### **Freelancer Account**
- **Email:** `omar.design@example.com`
- **Password:** `Freelancer@123`
- **Role:** Freelancer

### **Quick Start Guide**

#### **As a Client:**
1. Login with client credentials
2. Browse services at `browse-services.php`
3. Click on a service to view details
4. Add to cart
5. Go to cart and proceed to checkout
6. Complete 3-step checkout:
   - Step 1: Provide requirements (upload up to 3 files)
   - Step 2: Select payment method (Credit Card, PayPal, or Bank Transfer)
   - Step 3: Review and place order
7. View your orders at `my-orders.php`
8. Click on an order to manage it

#### **As a Freelancer:**
1. Login with freelancer credentials
2. Create a new service:
   - Go to `create-service.php`
   - Step 1: Basic information
   - Step 2: Upload images (1-3)
   - Step 3: Review and create
3. Manage services at `my-services.php`
4. View received orders at `my-orders.php`
5. Click on an order to start working

---

## 👥 User Roles

### **Guest Users**
- Browse services
- Search and filter
- View service details
- Register for an account

### **Client Users**
All guest features plus:
- Add services to cart
- Complete checkout
- Upload requirement files
- Manage orders
- Request revisions
- Mark orders as completed
- Cancel pending orders
- Update profile

### **Freelancer Users**
All guest features plus:
- Create services
- Edit services
- Manage service status
- Toggle featured services
- View received orders
- Start working on orders
- Upload deliverables
- Accept/reject revisions
- View statistics
- Update professional profile

---

## 🎯 Key Features by Use Case
 
### **UC1: User Registration**
- Role selection (Client/Freelancer)
- Form validation
- Password strength requirements
- Unique email check
- 10-digit user ID generation
### **UC2: User Login**
- Email and password authentication
- Role-based redirects
- Session management
- Remember me functionality
### **UC3: Profile Management**
- Personal information editing
- Profile photo upload (2MB max)
- Professional info (freelancers)
- Password change
- Statistics dashboard (freelancers)
### **UC4: Create Service**
- 3-step creation process
- Category and subcategory selection
- Price and delivery time
- Image upload (1-3 images, 5MB each)
- Featured service option
### **UC5: Edit Service**
- Update all service details
- Change status (Active/Inactive)
- Toggle featured status
- Image management
### **UC6: Browse Services**
- Search by keyword
- Filter by category
- Sort by date/price
- Pagination (12 per page)
- Featured services section
### **UC7: Service Details**
- Image gallery with thumbnails
- Service information
- Freelancer info card
- Booking details
- Add to cart/Order now
### **UC8: Add to Cart**
- Service validation
- Owner restriction
- Duplicate prevention
- Shopping cart session management
### **UC9: Shopping Cart**
- View all cart items
- Remove items
- Order summary with fees
- Proceed to checkout
### **UC10: Checkout**
**Step 1: Requirements**
- Service requirements text
- Special instructions
- Preferred deadline
- Upload up to 3 files (PDF, DOC, DOCX, TXT, JPG, PNG, ZIP)
**Step 2: Payment**
- Credit Card (with card form)
- PayPal (redirect info)
- Bank Transfer (instructions)
- Billing address
**Step 3: Review**
- Review all services
- Review requirements
- Review uploaded files
- Review payment method
- Place order
### **UC11: Order Management**
**Client Actions:**
- View order details
- Request revisions
- Mark as completed
- Cancel pending orders
**Freelancer Actions:**
- Start working
- Upload deliverables
- Accept/reject revisions
**Both:**
- View order timeline
- Download requirement files
- Track status
- View revision history

---

## 🎓 Educational Purpose

This project was created as a university assignment for **COMP 334 - Web Development**. It demonstrates:
- Full-stack web development
- Database design and implementation
- User authentication and authorization
- E-commerce functionality
- File upload and management
- Session management
- Security best practices
- Clean code principles

---

## ⭐ Star This Repository

If you found this project helpful, please give it a star! ⭐

---
