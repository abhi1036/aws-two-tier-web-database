# AWS Two-Tier Web Application with MySQL

A hands-on AWS project deploying a PHP student directory on one Ubuntu EC2 instance and a MySQL database on a separate Ubuntu EC2 instance.

## Architecture

![Two-tier architecture](architecture/architecture.svg)

The browser sends HTTP requests to the Apache/PHP web tier. PHP connects to MySQL on the separate database EC2 instance over private VPC networking (TCP 3306).

## Demonstration

The application was tested in the AWS lab and displayed student records retrieved from the MySQL database. The database query and private-network connectivity were also tested independently.

> **Lab status:** AWS resources may be stopped or terminated after testing to avoid ongoing charges. This repository documents the completed lab configuration; it is not a live hosted demo.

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

## Features

- Separate web and database EC2 instances.
- Apache, PHP and MySQLi on the web tier.
- MySQL on the database tier.
- Private connectivity between tiers.
- Dedicated read-only application database account.
- Database credentials stored outside the web document root.
- HTML output escaping and generic visitor-facing database error handling.

## Repository layout

- `web/index.php`: student directory application.
- `web/db-config.example.php`: safe configuration template.
- `database/setup.sql`: database schema and sample records.
- `architecture/architecture.svg`: architecture diagram.
- `docs/aws-deployment.md`: deployment, networking and security guide.
- `docs/troubleshooting.md`: common deployment and connectivity issues.
- `screenshots/`: deployment evidence.

## Deployment

Follow [docs/aws-deployment.md](docs/aws-deployment.md). Replace all example values with your own AWS environment values.

The application expects `/etc/university-db.php` to return a PHP array containing `host`, `user` and `password`. Never commit the real configuration file or credentials.

## Security

- Never commit passwords, private keys or cloud credentials.
- Do not expose MySQL TCP 3306 to the public internet.
- Restrict database ingress to the web tier security group.
- Use a dedicated least-privilege database account.
- Rotate credentials that have been exposed.
- This lab uses HTTP unless TLS is configured separately.

## Scope

This is a learning lab with two EC2 instances. It does not implement an Application Load Balancer, Auto Scaling, multi-AZ database failover or production-grade high availability.
