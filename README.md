# Faculty Performance Appraisal System

A web-based Faculty Performance Appraisal System developed using PHP, MySQL, HTML, CSS, and JavaScript. The system streamlines the evaluation and performance assessment process of faculty members by providing role-based access and automated score management.

## 📌 Features

- Faculty registration and login
- Faculty performance data submission
- Upload supporting documents and proofs
- Performance evaluation based on appraisal criteria
- HOD (Head of Department) review and verification
- Principal review and approval
- Role-based dashboard access
- Automated score calculation
- Report generation and record management

## 🛠️ Technologies Used

- Frontend: HTML, CSS, JavaScript
- Backend: PHP
- Database: MySQL
- Server: XAMPP / Apache

## 📂 Project Structure

```
Faculty-Performance-Appraisal/
│
├── uploads/
├── vendor/
├── css/
├── login.php
├── register.php
├── main.php
├── displayfaculty.php
├── displayhod.php
├── displayprincipal.php
├── upload.php
├── db.php
└── README.md
```

## 👥 User Roles

### Faculty
- Submit appraisal details
- Upload supporting documents
- View submitted records

### HOD
- Review faculty submissions
- Verify appraisal information
- Approve or recommend modifications

### Principal
- Final review and approval
- Monitor faculty performance reports

## 🚀 Installation

### 1. Clone Repository

```bash
git clone https://github.com/Arunadevi2004/Faculty-Performance-Appraisal.git
```

### 2. Move Project to XAMPP

Copy the project folder to:

```text
C:\xampp\htdocs\
```

### 3. Create Database

- Open phpMyAdmin
- Create a database
- Import the SQL file (if available)

### 4. Configure Database Connection

Update the database credentials in:

```php
db.php
```

Example:

```php
$host = "localhost";
$user = "root";
$password = "";
$database = "faculty_appraisal";
```

### 5. Start Server

- Start Apache
- Start MySQL

### 6. Run Application

Open:

```
http://localhost/Faculty-Performance-Appraisal/
```

## 📊 Modules

- Faculty Performance Entry
- Academic Activities Management
- Research and Publication Tracking
- Innovation and Entrepreneurship Activities
- Administrative Responsibilities
- Document Upload Management
- Evaluation Dashboard
- Performance Report Generation

## 🎯 Objectives

- Digitize the faculty appraisal process
- Reduce manual paperwork
- Improve transparency in evaluation
- Simplify performance tracking and reporting
- Enable efficient review by HODs and Principals

## 🔒 Security Features

- User Authentication
- Role-Based Access Control
- Secure Document Upload Handling
- Session Management

## 👩‍💻 Author

**Arunadevi M**  
BE Computer Science and Engineering  
Ramco Institute of Technology

GitHub: https://github.com/Arunadevi2004

## 📄 License

This project is developed for academic and institutional use.
