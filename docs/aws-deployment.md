# Step-by-Step AWS Deployment Guide

This guide builds the four-column University Student Directory using two Ubuntu EC2 instances:

- **Web tier:** Apache + PHP + MySQLi.
- **Database tier:** MySQL on a separate EC2 instance in a private subnet.
- **Connection:** PHP connects to MySQL over the VPC private network on TCP 3306.
- **Application features:** administrator login, add student, list students, and delete student.

The examples use the AWS region `ap-southeast-2` (Sydney), but you can use another region. Replace every placeholder such as `WEB_PRIVATE_IP`, `DB_PRIVATE_IP`, `VPC_ID`, and `YOUR_PUBLIC_IP/32` with your own values.

> This is a learning lab, not a production-ready high-availability design. HTTP is unencrypted; use HTTPS before exposing a real application or sensitive data.

## 1. Plan the network

Create a VPC, for example:

| Resource | Example |
|---|---|
| VPC CIDR | `10.0.0.0/16` |
| Public web subnet | `10.0.12.0/24` |
| Private DB subnet | `10.0.139.0/24` |
| Web EC2 | Public subnet, public IPv4 enabled |
| DB EC2 | Private subnet, no public IPv4 |

The example private IPs used in the lab were `10.0.12.68` for the web instance and `10.0.139.254` for the DB instance. Your addresses will differ.

In the AWS Console:

1. Open **VPC → Your VPCs → Create VPC**.
2. Create a VPC with your chosen IPv4 CIDR.
3. Create one public subnet and one private subnet in the VPC. For a simple lab they can be in the same Availability Zone; this is not an HA design.
4. Create and attach an Internet Gateway to the VPC.
5. In the public route table, add `0.0.0.0/0` pointing to the Internet Gateway. Associate the public subnet with this route table.
6. Keep the VPC local route so the two subnets can communicate privately.
7. For package downloads from the private DB subnet, create a NAT Gateway in the public subnet, allocate/associate an Elastic IP, and add `0.0.0.0/0` to the private subnet route table pointing to the NAT Gateway. Associate the private subnet with that route table.

**Cost note:** NAT Gateways and public IPv4 addresses can incur charges. Delete the NAT Gateway and release its Elastic IP when the lab is finished.

## 2. Create security groups

Create both security groups in the project VPC.

### Web security group (`web-sg`)

Inbound rules:

| Type | Port | Source |
|---|---:|---|
| SSH | 22 | Your public IP only, as `YOUR_PUBLIC_IP/32` |
| HTTP | 80 | Your chosen test client range; for a temporary public demo, `0.0.0.0/0` |

### Database security group (`db-sg`)

Inbound rule:

| Type | Port | Source |
|---|---:|---|
| MySQL/Aurora | 3306 | `web-sg` security group |

Do not allow public inbound MySQL (3306) or public SSH to the DB instance.

## 3. Launch the EC2 instances

Launch two Ubuntu Server EC2 instances in the same VPC.

**Web instance:** public web subnet, public IPv4 enabled, `web-sg`.

**Database instance:** private DB subnet, no public IPv4, `db-sg`.

Record both private IP addresses. Prefer Systems Manager Session Manager or SSH agent forwarding for private-instance administration; do not permanently copy private keys onto the web server.

## 4. Install Apache and PHP on the web instance

Run on the **web EC2**:

```bash
sudo apt update
sudo apt install apache2 php libapache2-mod-php php-mysql -y
sudo systemctl enable --now apache2
php -m | grep -i mysqli
```

## 5. Install and configure MySQL on the database instance

Run on the **DB EC2**:

```bash
sudo apt update
sudo apt install mysql-server -y
sudo systemctl enable --now mysql
sudo nano /etc/mysql/mysql.conf.d/mysqld.cnf
```

Under `[mysqld]`, set the listener to the DB instance's own private IP:

```ini
bind-address = DB_PRIVATE_IP
mysqlx-bind-address = 127.0.0.1
```

Then:

```bash
sudo systemctl restart mysql
sudo ss -lntp | grep ':3306'
```

## 6. Create the database and sample records

On the DB EC2, run:

```bash
sudo mysql
```

At the MySQL prompt:

```sql
CREATE DATABASE university CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE university;

CREATE TABLE student (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    course VARCHAR(100) NOT NULL
);

INSERT INTO student (name, email, course) VALUES
('Rahul Sharma', 'rahul@example.com', 'Computer Science'),
('Priya Patil', 'priya@example.com', 'Information Technology'),
('Amit Kumar', 'amit@example.com', 'Electronics');

SELECT * FROM student;
```

## 7. Create the application database account

The web application now needs to list, add, and delete records. On the DB EC2, open MySQL as an administrator:

```bash
sudo mysql
```

Create a dedicated account restricted to the web EC2 private IP. Replace the password with a unique strong password:

```sql
CREATE USER 'student_manager'@'WEB_PRIVATE_IP'
IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_STRONG_PASSWORD';

GRANT SELECT, INSERT, DELETE ON university.student
TO 'student_manager'@'WEB_PRIVATE_IP';

SHOW GRANTS FOR 'student_manager'@'WEB_PRIVATE_IP';
```

This account can read, add, and delete rows in `university.student`. It cannot update existing rows, alter the schema, or access other databases. Do not grant global privileges.

If you want to retain the old `student_reader` account for read-only testing, leave it in place. The application itself must use `student_manager`.

## 8. Test private connectivity

From the web EC2:

```bash
nc -zv DB_PRIVATE_IP 3306
mysql -h DB_PRIVATE_IP -u student_manager -p university
```

At the MySQL prompt:

```sql
SELECT * FROM student;
exit;
```

If `nc` is missing, install it with `sudo apt install netcat-openbsd -y`.

## 9. Configure the application and administrator password

On the web EC2, generate a password hash for the web application's administrator login. Choose a strong, unique administrator password:

```bash
php -r 'echo password_hash("REPLACE_WITH_YOUR_ADMIN_PASSWORD", PASSWORD_DEFAULT), PHP_EOL;'
```

Copy the generated hash. Do not use the example text literally.

Create the configuration outside the Apache document root:

```bash
sudo nano /etc/university-db.php
```

Use this format, replacing all values:

```php
<?php
return [
    'host' => 'DB_PRIVATE_IP',
    'user' => 'student_manager',
    'password' => 'YOUR_DATABASE_ACCOUNT_PASSWORD',
    'admin_password_hash' => 'YOUR_GENERATED_PASSWORD_HASH',
];
```

Protect the file:

```bash
sudo chown root:www-data /etc/university-db.php
sudo chmod 640 /etc/university-db.php
```

Copy `web/index.php` from the repository to the web EC2 as `/var/www/html/index.php`, then run:

```bash
sudo chown root:root /var/www/html/index.php
sudo chmod 644 /var/www/html/index.php
php -l /var/www/html/index.php
sudo systemctl restart apache2
```

Open `http://WEB_PUBLIC_IP/`. Sign in using the administrator password you chose. The page now supports adding a student and deleting a student record. Duplicate email addresses are rejected by the database's unique constraint.

Never commit the real `/etc/university-db.php` file, database password, administrator password, or password hash to GitHub. The example config in this repository contains placeholders only.

## 10. Test the application

1. Sign in to the directory.
2. Add a test student using a unique email address.
3. Confirm the new row appears in the table.
4. Delete that test student and confirm it disappears.
5. Try adding the same email twice; the second request should show a duplicate-email message.
6. Log out and confirm the login form appears.
7. Confirm unauthenticated requests cannot add or delete records.

## 11. Test database outage behavior

On the DB EC2:

```bash
sudo systemctl stop mysql
```

Refresh the application. It should show a generic unavailable message rather than credentials or a stack trace. Immediately restore MySQL:

```bash
sudo systemctl start mysql
sudo systemctl status mysql
```

Refresh and confirm the directory works again.

## 12. Security checks

- Keep the real database configuration outside the web root.
- Keep DB security-group ingress limited to the web security group.
- Do not expose port 3306 publicly.
- Use HTTPS before using this pattern for real users or sensitive data. Without HTTPS, login credentials and session traffic can be intercepted.
- This basic single-admin login is suitable for a learning lab, not a complete production identity system. For production, use HTTPS, rate limiting, stronger account management, and a proper authentication system.
- Remove temporary test scripts and copied private keys from the web server.

## 13. Clean up AWS resources

When finished, back up anything you want to keep, then remove resources in a deliberate order:

1. Terminate both EC2 instances.
2. Delete the NAT Gateway and wait until its state is deleted.
3. Release the NAT Gateway Elastic IP if it is no longer needed.
4. Review EBS volumes and snapshots; delete only those you no longer need.
5. Remove unused public IPv4 addresses and other billable resources.
6. Delete security groups, subnets, route tables, Internet Gateway, and VPC after dependent resources are removed.
7. Review **Billing → Bills** and **Cost Explorer** for remaining usage.

Terminating EC2 instances does not automatically delete every resource or erase charges already incurred.
