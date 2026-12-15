# Step-by-Step AWS Deployment Guide

This guide builds the four-column University Student Directory from scratch using two Ubuntu EC2 instances:

- **Web tier:** Apache + PHP + MySQLi.
- **Database tier:** MySQL on a separate EC2 instance in a private subnet.
- **Connection:** PHP connects to MySQL over the VPC private network on TCP 3306.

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

**Cost note:** NAT Gateways and public IPv4 addresses can incur charges. You can temporarily use a controlled alternative for package installation, but do not put a public IP on the database instance just to make package downloads work. Delete the NAT Gateway and release its Elastic IP when the lab is finished.

## 2. Create security groups

Create both security groups in the project VPC.

### Web security group (`web-sg`)

Inbound rules:

| Type | Port | Source |
|---|---:|---|
| SSH | 22 | Your public IP only, as `YOUR_PUBLIC_IP/32` |
| HTTP | 80 | Your chosen test client range; for a temporary public demo, `0.0.0.0/0` |

Outbound: allow the web instance to reach the DB security group on TCP 3306. Default outbound-all is acceptable for this learning lab, but can be narrowed.

### Database security group (`db-sg`)

Inbound rule:

| Type | Port | Source |
|---|---:|---|
| MySQL/Aurora | 3306 | `web-sg` security group |

Do not allow public inbound MySQL (3306) or public SSH to the DB instance. Using the web security group as the source is preferable to hard-coding the web instance IP in the security group.

## 3. Launch the EC2 instances

Launch two Ubuntu Server EC2 instances in the same VPC:

**Web instance**
- Subnet: public web subnet.
- Auto-assign public IPv4: enabled.
- Security group: `web-sg`.
- Key pair: select or create your SSH key pair.
- Record its private IP as `WEB_PRIVATE_IP` and public IP as `WEB_PUBLIC_IP`.

**Database instance**
- Subnet: private DB subnet.
- Auto-assign public IPv4: disabled.
- Security group: `db-sg`.
- Use the same key pair for this lab if you plan to SSH through the web host, or use AWS Systems Manager when configured.
- Record its private IP as `DB_PRIVATE_IP`.

Connect to the web instance from your computer:

```bash
chmod 400 CloudDevOps-Key.pem
ssh -i CloudDevOps-Key.pem ubuntu@WEB_PUBLIC_IP
```

For administration of a private instance, prefer Systems Manager Session Manager or SSH agent forwarding/bastion access. Do not permanently copy private keys onto the web server. If you temporarily copy a key for a lab exercise, remove it immediately afterward and consider rotating it if it was exposed.

## 4. Install Apache and PHP on the web instance

Run these commands on the **web EC2**:

```bash
sudo apt update
sudo apt install apache2 php libapache2-mod-php php-mysql -y
sudo systemctl enable --now apache2
sudo systemctl status apache2
php -m | grep -i mysqli
```

Install the MySQL command-line client for connectivity and permission tests:

```bash
sudo apt install mysql-client-core -y
```

Check that Apache is listening on port 80:

```bash
sudo ss -lntp | grep ':80'
```

## 5. Install and configure MySQL on the database instance

Connect to the private DB instance using your approved management path. Run on the **DB EC2**:

```bash
sudo apt update
sudo apt install mysql-server -y
sudo systemctl enable --now mysql
sudo systemctl status mysql
```

Edit the MySQL server configuration:

```bash
sudo nano /etc/mysql/mysql.conf.d/mysqld.cnf
```

Under `[mysqld]`, set `bind-address` to the **DB instance's own private IP**, not the web instance IP:

```ini
bind-address = DB_PRIVATE_IP
mysqlx-bind-address = 127.0.0.1
```

Save the file and restart MySQL:

```bash
sudo systemctl restart mysql
sudo systemctl status mysql
sudo ss -lntp | grep ':3306'
```

The listener should be on the DB private address (or another deliberately configured reachable interface), not only `127.0.0.1`.

## 6. Create the database and sample records

On the DB EC2:

```bash
sudo mysql
```

At the MySQL prompt, run:

```sql
CREATE DATABASE university
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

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

Alternatively, copy the repository's SQL file to the DB instance and execute it:

```bash
mysql -u root < database/setup.sql
```

The SQL file contains the same schema and sample records.

## 7. Create a least-privilege MySQL application account

Still on the DB EC2, open MySQL as an administrator:

```bash
sudo mysql
```

Create a dedicated account. Replace `WEB_PRIVATE_IP` with the web EC2 private IP and choose a unique strong password. Do not reuse your SSH key passphrase or another account password.

```sql
CREATE USER 'student_reader'@'WEB_PRIVATE_IP'
IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_STRONG_PASSWORD';

GRANT SELECT ON university.student
TO 'student_reader'@'WEB_PRIVATE_IP';

SHOW GRANTS FOR 'student_reader'@'WEB_PRIVATE_IP';

SELECT user, host
FROM mysql.user
WHERE user = 'student_reader';
```

The application only needs SELECT access. Do not grant INSERT, UPDATE, DELETE, or global privileges.

## 8. Test private network connectivity

On the web EC2, test TCP port 3306:

```bash
nc -zv DB_PRIVATE_IP 3306
```

If `nc` is missing:

```bash
sudo apt install netcat-openbsd -y
```

Then test MySQL authentication:

```bash
mysql -h DB_PRIVATE_IP -u student_reader -p university
```

At the MySQL prompt:

```sql
SELECT * FROM student;
exit;
```

You should see the three sample records.

## 9. Configure the PHP application securely

On the web EC2, create the configuration file outside the Apache document root:

```bash
sudo nano /etc/university-db.php
```

Use this PHP array format (replace the values; do not paste real credentials into GitHub):

```php
<?php
return [
    'host' => 'DB_PRIVATE_IP',
    'user' => 'student_reader',
    'password' => 'REPLACE_WITH_THE_SAME_UNIQUE_STRONG_PASSWORD',
];
```

Set ownership and permissions so Apache can read the file but ordinary users cannot:

```bash
sudo chown root:www-data /etc/university-db.php
sudo chmod 640 /etc/university-db.php
```

Copy the application file from your local clone to the web EC2, or create it directly at `/var/www/html/index.php`. From the repository root, one transfer option is:

```bash
scp -i CloudDevOps-Key.pem web/index.php ubuntu@WEB_PUBLIC_IP:/tmp/index.php
```

Then, on the web EC2:

```bash
sudo install -o root -g root -m 644 /tmp/index.php /var/www/html/index.php
rm -f /tmp/index.php
php -l /var/www/html/index.php
sudo systemctl restart apache2
```

Open `http://WEB_PUBLIC_IP/` in your browser. You should see the three student records.

## 10. Verify database permissions

From the web EC2, connect again:

```bash
mysql -h DB_PRIVATE_IP -u student_reader -p university
```

Read test:

```sql
SELECT * FROM student;
```

Write-denial test (this should fail with an access-denied/ERROR 1142 message):

```sql
INSERT INTO student (name, email, course)
VALUES ('Test User', 'test@example.com', 'Testing');
```

The failed INSERT confirms the application account is read-only. Exit the MySQL client with `exit;`.

## 11. Test application behavior during a database outage

On the DB EC2:

```bash
sudo systemctl stop mysql
sudo systemctl status mysql
```

Refresh the web page. It should return HTTP 503 and show a generic message that the student directory is temporarily unavailable. It should not expose credentials or a stack trace.

**Immediately restart MySQL after the test:**

```bash
sudo systemctl start mysql
sudo systemctl status mysql
```

Refresh the page and confirm the student records return.

## 12. Final security checks

On the web EC2:

```bash
sudo rm -f /var/www/html/info.php /var/www/html/db-test.php
sudo chown root:www-data /etc/university-db.php
sudo chmod 640 /etc/university-db.php
```

- Keep the real DB configuration outside the web root.
- Never commit passwords, private keys, or cloud credentials.
- Remove any temporary private key copied to the web server; retain your secure local copy.
- Keep DB security-group ingress limited to the web security group.
- Do not expose port 3306 publicly.
- Use HTTPS before using this pattern for real users or sensitive data.

## 13. Clean up AWS resources to avoid charges

When finished, back up anything you want to keep, then remove resources in a deliberate order:

1. Stop the application and confirm you no longer need the instances.
2. Terminate both EC2 instances.
3. Delete the NAT Gateway and wait until its state is deleted.
4. Release the Elastic IP allocated for the NAT Gateway if it is no longer needed.
5. Review EBS volumes and snapshots; delete only those you no longer need.
6. Remove unused load balancers, public IPv4 addresses, and other billable resources if any were created.
7. Delete security groups, subnets, route tables, Internet Gateway and VPC after dependent resources are removed.
8. Review **Billing → Bills** and **Cost Explorer** for remaining usage.

Terminating EC2 instances does not automatically delete every resource or erase charges already incurred. Billing data can take time to update.
