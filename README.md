# AWS Two-Tier Web Application with MySQL

A hands-on AWS project deploying a PHP student directory on one Ubuntu EC2 instance and a MySQL database on a separate Ubuntu EC2 instance.

## Architecture

```text
Browser --HTTP--> Web EC2 (Apache + PHP + MySQLi)
                         |
                         | MySQL TCP 3306 over private VPC networking
                         v
                  Database EC2 (MySQL)
                         |
                         v
                  university.student
```

## Features
- Separate web and database EC2 instances.
- Apache, PHP and MySQLi on the web tier.
- MySQL on the database tier.
- Private connectivity between tiers.
- Dedicated read-only application database account.
- Database credentials stored outside the web document root.
- HTML output escaping and generic visitor-facing database error handling.

## Repository layout
- web/index.php: student directory application.
- web/db-config.example.php: safe configuration template.
- database/setup.sql: database schema and sample records.
- docs/aws-deployment.md: deployment, networking and security guide.

## Deployment
Follow docs/aws-deployment.md. Replace all example values with your own AWS environment values.

The application expects /etc/university-db.php to return a PHP array containing host, user and password. Never commit the real configuration file or credentials.

## Security
- Never commit passwords, private keys or cloud credentials.
- Do not expose MySQL TCP 3306 to the public internet.
- Restrict database ingress to the web tier security group.
- Use a dedicated least-privilege database account.
- Rotate credentials that have been exposed.
- This lab uses HTTP unless TLS is configured separately.

## Scope
This is a learning lab with two EC2 instances. It does not implement an Application Load Balancer, Auto Scaling, multi-AZ database failover or production-grade high availability.
