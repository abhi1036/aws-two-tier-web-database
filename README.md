# AWS Two-Tier Web Application with MySQL

A hands-on AWS lab that deploys a PHP-based University Student Directory on one Ubuntu EC2 instance and a MySQL database on a separate Ubuntu EC2 instance.

## Architecture

![Two-tier architecture](architecture/architecture.svg)

- **Web tier:** Ubuntu EC2, Apache, PHP and MySQLi.
- **Database tier:** Ubuntu EC2 running MySQL in a private subnet.
- **Network path:** Browser → HTTP (TCP 80) → Apache/PHP → private VPC connection (TCP 3306) → MySQL.
- **Database access:** A dedicated `student_reader` account with SELECT permission only.

This is a two-instance learning lab. It does not include an Application Load Balancer, Auto Scaling, multi-AZ database failover or production-grade high availability.

## Application

The University Student Directory reads the `student` table and displays:

| ID | Name | Email | Course |
|---:|---|---|---|
| 1 | Rahul Sharma | rahul@example.com | Computer Science |
| 2 | Priya Patil | priya@example.com | Information Technology |
| 3 | Amit Kumar | amit@example.com | Electronics |

The PHP application handles database failures with a generic HTTP 503 response and escapes values before rendering them in HTML.

## Deploy it yourself

Follow the complete [step-by-step AWS deployment guide](docs/aws-deployment.md). It covers:

1. VPC, public/private subnets, Internet Gateway, NAT Gateway and route tables.
2. Web and database security groups.
3. Ubuntu EC2 instance setup.
4. Apache, PHP, MySQL and MySQL client installation.
5. MySQL server binding to the DB private IP.
6. Database/table creation and sample records.
7. A least-privilege MySQL account.
8. Private connectivity and PHP application configuration.
9. Read-only permission testing and database outage testing.
10. Security checks and AWS resource cleanup.

See the [troubleshooting guide](docs/troubleshooting.md) if you encounter installation, networking, authentication or service errors.

## Repository layout

- `web/index.php` — PHP student directory.
- `web/db-config.example.php` — safe PHP configuration template.
- `database/setup.sql` — database schema, sample records and commented least-privilege account commands.
- `architecture/architecture.svg` — architecture diagram.
- `docs/aws-deployment.md` — end-to-end deployment instructions.
- `docs/troubleshooting.md` — common errors and diagnostic commands.
- `screenshots/` — deployment evidence, if added.

## Configuration and security

The application loads its database settings from `/etc/university-db.php` on the web EC2. The file must return a PHP array with `host`, `user` and `password` keys. Use `web/db-config.example.php` as a reference.

Never commit the real configuration file, passwords, private keys or cloud credentials. Keep MySQL TCP 3306 private and allow it only from the web tier security group. The application account should have SELECT access only.

The guide uses HTTP for a simple lab demonstration. Configure HTTPS before using a public application with real users or sensitive data.

## Cost warning

NAT Gateways, public IPv4 addresses, EC2 instances, EBS storage and data transfer can incur AWS charges. Follow the cleanup section in the deployment guide and review AWS Billing after the lab. Deleting EC2 instances alone does not necessarily remove all billable resources.

## Screenshots

The following screenshots document the AWS environment and application tests. They will render once the corresponding image files are pushed into the `screenshots/` directory.

### 1. VPC and subnet resource map

![VPC resource map](screenshots/01-vpc-and-subnets.webp)

### 2. EC2 instances

![EC2 instances](screenshots/02-ec2-instances.webp)

### 3. Security group rules

![Security group inbound rules](screenshots/03-security-groups.webp)

### 4. University Student Directory

![University Student Directory application](screenshots/04-web-application.webp)

### 5. MySQL database query

![MySQL student records](screenshots/05-database-records.webp)

### 6. Private network connectivity

![Private network connectivity test](screenshots/06-private-connectivity.webp)

### 7. Private subnet route table

![Private route table](screenshots/07-route-tables.webp)
