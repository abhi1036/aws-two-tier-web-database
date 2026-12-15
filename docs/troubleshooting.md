# Troubleshooting Guide

Use this guide when the two-tier PHP/MySQL student directory does not behave as expected. Run commands on the indicated instance.

## 1. Web page does not load

On the web EC2:

```bash
sudo systemctl status apache2
sudo systemctl restart apache2
sudo ss -lntp | grep ':80'
sudo tail -n 80 /var/log/apache2/error.log
sudo tail -n 80 /var/log/apache2/access.log
```

Check that the web EC2 has a public IPv4 address (or another intended access path), and that the web security group allows inbound TCP 80 from your client network.

## 2. PHP is displayed as text or does not execute

On the web EC2:

```bash
php -v
php -l /var/www/html/index.php
php -m | grep -i mysqli
sudo systemctl restart apache2
```

Install missing packages with `sudo apt install php libapache2-mod-php php-mysql -y`. Do not leave a public phpinfo page deployed.

## 3. PHP returns HTTP 503 / database temporarily unavailable

The application intentionally returns HTTP 503 with a generic message if the DB connection or query fails. On the web EC2, inspect the Apache error log:

```bash
sudo tail -n 80 /var/log/apache2/error.log
```

Check the configuration file and permissions without printing or sharing the password:

```bash
sudo ls -l /etc/university-db.php
sudo php -l /etc/university-db.php
sudo chown root:www-data /etc/university-db.php
sudo chmod 640 /etc/university-db.php
```

Confirm the file returns an array with keys `host`, `user`, and `password`; its host must be the DB EC2 private IP.

## 4. TCP 3306 connection times out

From the web EC2:

```bash
nc -zv DB_PRIVATE_IP 3306
```

A timeout usually indicates a network path or firewall issue. Check:

- The DB security group allows inbound TCP 3306 from `web-sg`.
- The web security group permits outbound traffic to the DB.
- Both instances are in the same VPC or have a valid routed connection.
- The subnet route tables retain the VPC local route.
- Network ACLs permit the connection and return traffic.
- MySQL is listening on the DB private interface.

On the DB EC2:

```bash
sudo systemctl status mysql
sudo ss -lntp | grep ':3306'
```

## 5. MySQL service will not start

On the DB EC2:

```bash
sudo systemctl status mysql
sudo journalctl -u mysql --no-pager -n 80
sudo grep -nE 'bind-address|mysqlx-bind-address' /etc/mysql/mysql.conf.d/mysqld.cnf
```

The `bind-address` must be an IP assigned to the DB server, not the web server's IP. For this lab, use the DB instance's private IP. After correcting the configuration:

```bash
sudo systemctl restart mysql
sudo systemctl status mysql
```

## 6. MySQL says Access denied for user

Check that the MySQL account's host restriction matches the web instance source and that the password in `/etc/university-db.php` matches the MySQL account password. Do not share the password in logs or chat.

On the DB EC2, inspect the account host:

```sql
SELECT user, host FROM mysql.user WHERE user = 'student_reader';
SHOW GRANTS FOR 'student_reader'@'WEB_PRIVATE_IP';
```

Use the exact host value returned by the first query in the SHOW GRANTS statement. The app needs only SELECT on `university.student`.

## 7. INSERT is denied with ERROR 1142

This is expected for the application account. The account is intentionally granted SELECT only:

```sql
GRANT SELECT ON university.student
TO 'student_reader'@'WEB_PRIVATE_IP';
```

Do not add write privileges just to make the denial disappear.

## 8. Private DB instance cannot run apt update

A private subnet does not automatically have internet access. If the DB instance needs outbound package downloads, the private route table needs a default route through a NAT Gateway in a public subnet, and the NAT Gateway must be available. Check its state, public subnet route to the Internet Gateway, and the private subnet route to the NAT Gateway.

NAT Gateways incur charges. Remove the NAT Gateway and its unused Elastic IP when you no longer need them.

## 9. MySQL command not found on the web instance

The web EC2 may have PHP's MySQLi extension but not the MySQL command-line client. Install it:

```bash
sudo apt update
sudo apt install mysql-client-core -y
```

The client package does not install or run the MySQL server locally. The MySQL server remains on the DB EC2.

## 10. Ping works but the application still cannot connect

Ping checks ICMP reachability only. It does not prove TCP 3306 is reachable or that MySQL authentication works. Test in order:

1. `nc -zv DB_PRIVATE_IP 3306` from the web EC2.
2. `mysql -h DB_PRIVATE_IP -u student_reader -p university`.
3. `SELECT * FROM student;`.

## 11. Cost cleanup

Terminating EC2 instances does not automatically remove every billable resource. Review NAT Gateways, Elastic IPs/public IPv4 addresses, EBS volumes, snapshots, load balancers and other resources. Do not delete data or snapshots until you are sure they are no longer needed. Check AWS Billing after cleanup.
