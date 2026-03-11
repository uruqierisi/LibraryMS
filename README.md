# 📚 LibraryMS – Advanced Library Management System

![PHP](https://img.shields.io/badge/PHP-Backend-blue)
![MySQL](https://img.shields.io/badge/MySQL-Database-orange)
![JavaScript](https://img.shields.io/badge/JavaScript-Frontend-yellow)
![HTML5](https://img.shields.io/badge/HTML5-Markup-red)
![CSS3](https://img.shields.io/badge/CSS3-Styling-blue)
![License](https://img.shields.io/badge/License-MIT-lightgrey)

**LibraryMS** is a full-stack **Library Management System** built using **PHP, MySQL, HTML, CSS, and JavaScript**.

The application allows administrators, librarians, and students to **manage books, borrow and return library materials, reserve unavailable books, and track library activity** through a simple and structured web interface.

This project was developed to demonstrate **full-stack web development, database design, authentication systems, and role-based access control**.

---

# 📌 Features

### 🔐 Authentication System

Secure user authentication using **PHP sessions and password hashing**.

Users can:

* Register accounts
* Login securely
* Logout safely
* Access role-based pages

---

### 👥 Role-Based Access

The system supports three user roles:

* **Admin** – manages users and books
* **Librarian** – approves borrow requests and processes returns
* **Student** – browses the catalog and borrows books

---

### 📚 Book Management

Administrators can manage the library catalog.

Features include:

* Adding new books
* Editing book information
* Deleting books
* Uploading book cover images
* Managing categories and authors

---

### 📖 Borrow & Return System

Students can request books and librarians manage the process.

Workflow:

```
Borrow Request → Librarian Approval → Borrowed → Returned
```

Each borrow includes:

* Borrow date
* Due date
* Return status

---

### 📌 Reservation System

If a book is currently borrowed, users can **reserve it**.

Features include:

* Reservation queue
* Automatic availability update
* Cancel reservations

---

### 💰 Fine Management

The system automatically calculates **late return fines**.

Example:

```
€1 per day for overdue books
```

Fine status can be:

```
Unpaid
Paid
Waived
```

---

### 📊 Admin Dashboard

Administrators have access to a dashboard that displays:

* Total books
* Total users
* Active borrows
* Pending requests
* Library activity logs

Charts are generated using **Chart.js**.

---

### 🔍 Search & Filter

Users can quickly find books using:

* Title search
* Author filter
* Category filter
* Availability filter
* Pagination for large catalogs

---

# 🛠 Technologies Used

### Backend

* PHP
* MySQL / MariaDB
* MySQLi Prepared Statements

### Frontend

* HTML5
* CSS3
* JavaScript (ES6)

### Tools

* Chart.js
* Apache Server (XAMPP / Laragon)

---

# 🏗 System Architecture

The system follows a **modular PHP architecture**.

```
User Interface (HTML/CSS/JS)
        ↓
Application Logic (PHP)
        ↓
Database Queries (MySQLi)
        ↓
MySQL Database
```

### Explanation

**Frontend**

Handles user interaction and UI display.

**PHP Backend**

Processes requests, authentication, and business logic.

**Database Layer**

Handles data storage for users, books, borrows, and reservations.

---

# 🗄 Database Structure

### Users Table

```
id
name
email
password
role_id
created_at
```

### Books Table

```
id
title
author_id
category_id
isbn
description
cover_image
created_at
```

### Borrow Requests Table

```
id
user_id
book_id
status
borrow_date
due_date
```

### Reservations Table

```
id
user_id
book_id
reservation_date
status
```

### Fines Table

```
id
borrow_id
amount
status
created_at
```

---

# 📷 Screenshots

### Login Page

<img width="1919" height="934" alt="image" src="https://github.com/user-attachments/assets/771c01be-32d7-4bc6-86df-b1240b86b5f0" />


### Library Dashboard

<img width="1904" height="941" alt="image" src="https://github.com/user-attachments/assets/a73e109c-3efc-4d6f-9ccc-fa5341404a5a" />


### Book Catalog

<img width="1903" height="940" alt="image" src="https://github.com/user-attachments/assets/c6b6013a-d3fa-40bf-a7b1-c35c9a4478f6" />


### Borrow Requests

<img width="1902" height="940" alt="image" src="https://github.com/user-attachments/assets/090a68a4-38b6-4862-b536-a468d2957143" />


---

# ⚙ Installation

Clone the repository:

```
git clone https://github.com/uruqierisi/libraryms.git
```

Navigate into the project folder:

```
cd libraryms
```

---

# ▶ Running the Application

Move the project folder into your server directory:

### XAMPP

```
C:\xampp\htdocs\libraryms
```

### Laragon

```
C:\laragon\www\libraryms
```

---

Start **Apache** and **MySQL**.

Import the database:

```
database.sql
```

Open the application in your browser:

```
http://localhost/libraryms
```

---

# 📁 Project Structure

```
libraryms
│
├── config
│   ├── database.php
│   └── auth_helper.php
│
├── auth
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── admin
│   ├── dashboard.php
│   ├── manage_books.php
│   ├── manage_users.php
│   └── reports.php
│
├── librarian
│   ├── borrow_requests.php
│   └── returns.php
│
├── user
│   ├── catalog.php
│   ├── borrow.php
│   └── reservations.php
│
├── assets
│   ├── css
│   └── js
│
├── uploads
├── database.sql
├── index.php
└── README.md
```

---

# 🔒 Security Features

* Password hashing using **bcrypt**
* Prepared statements to prevent **SQL injection**
* Session regeneration on login
* Output sanitization using **htmlspecialchars()**

---

# 🚧 Future Improvements

* Email notifications for reservations
* Book barcode system
* REST API integration
* Mobile-friendly UI improvements
* Docker deployment
* Library analytics system

---

# 👨‍💻 Author

**Eris Uruqi**
Software Developer

GitHub:
https://github.com/uruqierisi

---

⭐ If you like this project, consider giving it a **star on GitHub**.
