# AWS Deployment Guide

Use your own account values and replace all placeholders.

## Network
Create a VPC with separate subnets for the web and database tiers. Ensure the VPC local route allows private communication between them. The database should use private addressing and should not be directly reachable from the public internet.

## Security groups
Web tier:
- Allow inbound TCP 80 only from the intended client range.
- Allow SSH TCP 22 only from your trusted public IP or use a controlled management path.
- Allow outbound TCP 3306 to the database security group.

Database tier:
- Allow inbound TCP 3306 with the web security group as the source.
- Do not allow MySQL from 0.0.0.0/0.
- Restrict administrative access.

Prefer security-group references over hard-coded instance IPs.

## Web tier
On Ubuntu, install Apache, PHP and the PHP MySQLi extension. Deploy web/index.php to the Apache document root, commonly /var/www/html/index.php. Confirm Apache is running and PHP can load mysqli.

## Database tier
Install and start MySQL. Run database/setup.sql on the database instance. Create a dedicated application account, restricted to the web instance:

```sql
CREATE USER 'student_reader'@'WEB_PRIVATE_IP'
IDENTIFIED BY 'USE_A_NEW_UNIQUE_PASSWORD';

GRANT SELECT ON university.student
TO 'student_reader'@'WEB_PRIVATE_IP';

SHOW GRANTS FOR 'student_reader'@'WEB_PRIVATE_IP';
```

The application only performs SELECT queries and does not need write privileges.

## Application configuration
Create /etc/university-db.php on the web instance using web/db-config.example.php as a template. Set the database private address and dedicated account credentials. Do not place the real file in the public web root or commit it.

On Ubuntu with Apache, the web worker commonly uses www-data. Verify the actual group, then protect the file:

```bash
sudo chown root:www-data /etc/university-db.php
sudo chmod 640 /etc/university-db.php
php -l /var/www/html/index.php
sudo systemctl restart apache2
```

## Connectivity troubleshooting
From the web instance:

```bash
nc -zv DATABASE_PRIVATE_IP 3306
```

If connection fails, check MySQL service/listener, bind address, security-group ingress and egress, VPC routes, and the MySQL account host restriction.

## Cost cleanup
EC2, EBS, public IPv4 addresses, NAT Gateways and data transfer can incur charges. Stop or terminate lab resources when unused and delete billable resources such as NAT Gateways when appropriate. Review AWS Billing after the lab.
