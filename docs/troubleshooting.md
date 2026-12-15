# Troubleshooting Guide

This guide covers common issues encountered when deploying the two-tier PHP/MySQL lab.

## 1. Web page does not load

Check that the web EC2 instance is running and has a reachable public address or an approved access path. Verify the web security group allows inbound TCP 80 from the intended client network.

On Ubuntu:

```bash
sudo systemctl status apache2
sudo systemctl restart apache2
sudo ss -lntp | grep ':80'
```

Check Apache logs:

```bash
sudo tail -n 80 /var/log/apache2/error.log
sudo tail -n 80 /var/log/apache2/access.log
```

## 2. PHP is displayed as text or does not execute

Confirm PHP and the Apache PHP integration are installed. Check PHP syntax and restart Apache after configuration changes:

```bash
php -v
php -l /var/www/html/index.php
sudo systemctl restart apache2
```

Do not leave a public phpinfo page deployed.

## 3. PHP reports that MySQLi is missing

Check the extension:

```bash
php -m | grep -i mysqli
```

Install the distribution's PHP MySQL extension package if missing, then restart Apache.

## 4. Application returns a 503 response

The application deliberately displays a generic unavailable message when the database connection or query fails. Inspect the Apache error log for the exception class, then verify:

- `/etc/university-db.php` exists and returns a PHP array.
- The keys `host`, `user` and `password` are correct.
- Apache can read the file.
- The database host is the database instance's private address.
- MySQL is running and listening on the expected interface.
- The database security group permits TCP 3306 from the web security group.

Check file ownership and permissions:

```bash
sudo chown root:www-data /etc/university-db.php
sudo chmod 640 /etc/university-db.php
```

Adjust the group if your Apache worker uses a different group.

## 5. TCP 3306 connection times out

From the web instance:

```bash
nc -zv DATABASE_PRIVATE_IP 3306
```

A timeout usually points to a network path or firewall rule. Check the VPC local route, subnet network ACLs, database security-group ingress and web security-group egress. Allow TCP 3306 from the web tier security group only.

On the database instance:

```bash
sudo systemctl status mysql
sudo ss -lntp | grep ':3306'
```

Confirm MySQL is listening on an address reachable through the private interface, not only on loopback.

## 6. MySQL access denied

Check that the MySQL account's host restriction matches the web instance source and that the account has the required grant:

```sql
SHOW GRANTS FOR 'student_reader'@'WEB_PRIVATE_IP';
```

The application performs SELECT only, so a SELECT grant on `university.student` is sufficient. Do not use the MySQL root account from the web application.

## 7. Query returns no rows or table does not exist

On the database instance:

```sql
USE university;
SHOW TABLES;
SELECT * FROM student;
```

If required, run `database/setup.sql` using an administrative MySQL account.

## 8. Ping succeeds but the application still cannot connect

Ping tests ICMP reachability only. It does not prove that MySQL TCP port 3306 is reachable or that MySQL authentication works. Test the actual port with `nc -zv`, then test database login and the SELECT query.

## 9. Cost cleanup after the lab

Terminating EC2 instances does not automatically remove every billable resource. Review and remove resources you no longer need, including NAT Gateways, unattached EBS volumes and unused Elastic IP addresses. Check the AWS Billing console for remaining usage.

Never delete storage or snapshots until you are certain you no longer need the data.
