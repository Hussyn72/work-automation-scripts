# Work Automation Scripts

This repository contains a collection of **independent scripts** developed to automate various operational tasks.  
These scripts are designed to integrate with **APIs**, interact with **databases**, and handle **business workflows** without manual intervention.

---

## 🚀 Features

- Automates **eSIM delivery status updates** using WooCommerce API.
- Integrates with multiple third-party APIs.
- Handles bulk data updates and synchronization tasks.
- Generates logs for all operations for better traceability.
- Reduces manual effort and improves operational efficiency.

---

## 📌 Included Scripts

### **1. change_deliverystatusof_esim.php**
**Purpose:**  
Automates the **eSIM delivery status update process** by:
- Fetching active eSIM orders from PostgreSQL
- Checking order status via **WooCommerce API**
- Updating order status to **Completed** when all activations are confirmed
- Updating `anonymous` records in the database
- Logging the entire execution for auditing purposes

**Key Highlights:**
- Uses **cURL** for API requests
- Uses **PostgreSQL** for database operations
- Secure logging implemented at every stage

---

## 🛠️ Tech Stack

| **Component**   | **Technology Used** |
|---------------|----------------------|
| **Language**   | PHP / Shell Scripts |
| **APIs**       | WooCommerce REST API, Custom APIs |
| **Database**   | PostgreSQL / MySQL |
| **Automation** | Cron Jobs & Scheduled Scripts |
| **Logging**    | File-based structured logs |

---

## ⚙️ Setup & Usage

### **1. Clone the Repository**
```bash
git clone https://github.com/<your-username>/work-automation-scripts.git
cd work-automation-scripts

2. Configure Database Connection
Update the database credentials in your PHP or script files:


$DBConn = pg_connect(YOUR DB CREDENTIALS);

3. Add API Credentials
For scripts using WooCommerce or other APIs, configure the credentials inside the relevant file or store them in .env:

WOO_COMMERCE_KEY=your_consumer_key
WOO_COMMERCE_SECRET=your_consumer_secret
API_BASE_URL=https://yourapi.example.com

4. Run the Script

php change_deliverystatusof_esim.php

📂 Suggested Folder Structure
Organize your repo for future scalability:

pgsql
Copy code
work-automation-scripts/
├── esim/
│   ├── change_deliverystatusof_esim.php
│   └── logs/
│       └── change_deliverystatusof_esim.log
├── integrations/
│   ├── woo-commerce/
│   ├── amazon-sp-api/
├── misc/
│   ├── data-cleanup.php
│   ├── cron-jobs.php
├── README.md
└── .gitignore
```

🧩 Future Enhancements
Add environment variable support for secure credential management.

Create a centralized logging dashboard.

Add unit tests for better reliability.

Convert repetitive PHP scripts into reusable API services.

👨‍💻 Author
Mohd Hussain
Full Stack Developer | API Integrations | Automation Specialist

🔗 GitHub
🔗 LinkedIn

🏷️ License
This project is for internal automation and is not intended for public distribution.
