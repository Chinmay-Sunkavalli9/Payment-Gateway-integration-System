# 🍰 Cake Ordering and Payment Gateway Integration System

A web-based Cake Ordering System that allows customers to explore cakes, manage their shopping cart, place orders, and make online payments through Razorpay.

## 🚀 Features

### Customer Features
- User registration and login
- OTP verification
- Browse available cakes
- View cake details
- Add and manage cart items
- Place cake orders
- Online payment integration
- View order history
- Track order status
- Submit product reviews

### Admin Features
- Admin dashboard
- Add and manage cake products
- Manage customer orders
- View order details
- Monitor payment status

### Payment Features
- Razorpay payment gateway integration
- Payment verification
- Payment success and failure handling
- Order confirmation after successful payment

## 🛠️ Technologies Used

**Frontend**
- HTML5
- CSS3
- JavaScript
- Bootstrap (if used)

**Backend**
- PHP
- PDO

**Database**
- MySQL

**Payment Gateway**
- Razorpay

**Development Environment**
- WAMP Server
- Visual Studio Code
- Git and GitHub

## 📁 Project Structure

```text
cake-ordering/
│
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── config/
│   └── db.php
│
├── database/
│   ├── setup.sql
│   └── db-update.sql
│
├── includes/
│
├── admin.php
├── dashboard.php
├── index.php
├── login.php
├── products.php
├── cart.php
├── checkout.php
├── orders.php
├── payment-verify.php
└── README.md
```

## ⚙️ Installation and Setup

1. Install WAMP Server.
2. Clone this repository:

```bash
git clone https://github.com/Chinmay-Sunkavalli9/Payment-Gateway-integration-System.git
```

3. Move the project folder into the WAMP `www` directory.
4. Start Apache and MySQL.
5. Create a MySQL database named `cake_ordering`.
6. Import the database setup SQL file using phpMyAdmin.
7. Configure local database and Razorpay credentials in `config/local.php`.
8. Open the project in your browser:

```text
http://localhost/cake-ordering/
```

## 🔐 Security

- Database credentials are stored in a local configuration file.
- Sensitive configuration files are excluded using `.gitignore`.
- PDO prepared statements are used for database operations.
- Razorpay payment verification is implemented.

## 💳 Payment Gateway

This project integrates Razorpay for online payment processing.

Use your own Razorpay test credentials for testing. Never upload API secrets to GitHub.

## 👩‍💻 Developer

**Chinmay Sunkavalli**

- GitHub: https://github.com/chinmaysunkavalli19
- LinkedIn: https://www.linkedin.com/in/chinmaysunkavalli

## 📌 Project Status

Developed as a practical web development project to demonstrate PHP, MySQL, and payment gateway integration.