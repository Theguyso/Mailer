<div align="center">

# 🚀 PHP Bulk Mailer System

**A lightweight, privacy‑focused email marketing tool for high‑volume sending**

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square\&logo=php\&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=flat-square\&logo=mysql\&logoColor=white)](https://mysql.com)
[![PHPMailer](https://img.shields.io/badge/PHPMailer-6.9-blue?style=flat-square)](https://github.com/PHPMailer/PHPMailer)
[![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)](LICENSE)

[Features](#-features) • [Installation](#-installation) • [Usage](#-usage) • [Structure](#-project-structure)

</div>

---

## ⚡ Overview

The **PHP Bulk Mailer System** is built to handle large‑scale email campaigns while respecting privacy and minimizing SMTP throttling issues. It uses an optimized **BCC batching strategy** to deliver thousands of emails efficiently without exposing recipient addresses.

Designed for developers who want **speed, control, and simplicity** — no bloated dashboards, no third‑party lock‑in.

---

## ✨ Features

* 🚀 **Smart Batching** — Send emails in optimized BCC batches to reduce SMTP rate‑limit blocks
* 🛡️ **Privacy‑First Headers** — Recipients are masked as *“Valued Subscriber”*
* 📝 **HTML Email Editor** — Full support for rich, responsive templates
* 👥 **Subscriber Manager** — Import via CSV or manage contacts manually
* 🚫 **Unsubscribe System** — Built‑in unsubscribe handling
* 📊 **Live Campaign Monitor** — Real‑time progress bar & delivery status
* 🔍 **Searchable Lists** — Quickly locate and manage subscribers

---

## 🛠️ Installation

### 1️⃣ Clone the Repository

```bash
git clone https://github.com/theguyso/mailer.git
cd mailer
```

### 2️⃣ Install Dependencies

This project uses **PHPMailer** via Composer:

```bash
composer install
```

### 3️⃣ Database Setup

Create a MySQL database (e.g. `mailer`) and run:

```sql
CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject VARCHAR(255),
    html_body TEXT,
    status VARCHAR(50) DEFAULT 'draft',
    scheduled_at DATETIME NULL
);

CREATE TABLE subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE,
    is_subscribed TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE email_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subscriber_id INT,
    announcement_id INT,
    status VARCHAR(50),
    error_message TEXT,
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### 4️⃣ Configuration

Rename `config.example.php` → `config.php` and update your SMTP credentials:

```php
define("SMTP_HOST", "smtp.zoho.com");
define("SMTP_USER", "your-email@zoho.com");
define("SMTP_PASS", "your-app-password");
define("SMTP_PORT", 587);
```

> ⚠️ **Security Tip:** Never commit `config.php` to GitHub. The included `.gitignore` already protects it.

---

## 📖 Usage

### 🔐 Dashboard Access

Open your browser and navigate to:

```
http://localhost/mailer/
```

### 👥 Managing Subscribers

* Go to **Manage Subscribers**
* Import contacts via **CSV** (Email in column A)
* Manually add or search subscribers

### ✉️ Creating a Campaign

1. Open the **Dashboard**
2. Enter a subject and HTML email body
3. Click **Save as Draft**

### 🚀 Sending a Campaign

1. Click **Send Now** on a draft
2. Open the **Monitor Page**
3. Click **Trigger Batch**

> ⚡ Sends ~**50 emails per second** using the optimized BCC engine

---

## 📂 Project Structure

```text
mailer/
├── admin/
│   ├── dashboard.php      # Main control panel
│   ├── subscribers.php   # Subscriber manager
│   ├── monitor.php       # Live progress tracker
│   └── ...
├── cron/
│   ├── send_batch.php     # Standard sender
│   └── send_batch_bcc.php # High‑speed BCC sender
├── templates/             # HTML email templates
├── config.example.php     # Configuration template
├── index.php              # Admin gateway
└── README.md              # Documentation
```

---

<div align="center">

**Built with ❤️ using PHP & MySQL by 4ggrx**

</div>
