# Deployment and Free Hosting Guide

| Item | Value |
| --- | --- |
| Application artifact | `target/opga.jar` (Spring Boot executable JAR) |
| Runtime | Java 21 |
| Database | MySQL 8.0/8.4 recommended; MariaDB 10.4+ works locally |
| Persistent state | MySQL data directory + upload volume (`UPLOAD_DIR`) |
| Public entry point | HTTPS reverse proxy on port 443 |
| Last hosting check | 11 December 2026 |

## 1. Runtime requirements

The application needs:

- one Java 21 process (about 512 MB to 1 GB RAM is sufficient for a small deployment);
- one MySQL-compatible database;
- a writable, persistent directory for listing photographs;
- outbound HTTPS only for optional Google Fonts (the UI has system-font fallbacks);
- no Redis, mail server, map API or object storage for the current feature set.

Environment variables:

| Variable | Production guidance |
| --- | --- |
| `PORT` | Usually injected by the platform; default `8080` |
| `DB_URL` | `jdbc:mysql://HOST:3306/pg_accommodation_java?useUnicode=true&characterEncoding=utf8&serverTimezone=UTC` |
| `DB_USER` | Dedicated application user, not `root` |
| `DB_PASS` | Strong, randomly generated secret |
| `UPLOAD_DIR` | Absolute path to the mounted volume, for example `/app/uploads` |
| `SECURE_COOKIES` | `true` behind HTTPS |
| `THYMELEAF_CACHE` | `true` in production |

Generate secrets with a password manager or `openssl rand -base64 32`. Never commit `.env`.

## 2. Local Docker run

The repository includes [`compose.yaml`](../compose.yaml) with MySQL 8.4, the application, a database
volume and an upload volume.

```powershell
Copy-Item .env.example .env
# Edit .env and replace the example database passwords.
docker compose up --build
```

The application is available at <http://localhost:8080>. Flyway creates the schema automatically. To
load the fictional demo seed once:

```powershell
Get-Content demo\demo-data.sql | docker compose exec -T db mysql -u opga -p pg_accommodation_java
```

Replace `opga`/the password with the values from `.env`. Do not load demo data on a public host.

## 3. Hosting evaluation

The requirements are unusual for free hosting because the application needs **both** a long-running
JVM and a **MySQL** database with persistent uploads. Many "free" platforms provide only a sleeping web
service, a short-lived database or a filesystem that is erased on redeploy.

Facts below were checked on 11 December 2026 from the providers' own pages. Free tiers change; re-check
before creating an account.

| Option | Application hosting | MySQL | Persistence and limits | Cost | Fit |
| --- | --- | --- | --- | --- | --- |
| **Oracle Cloud Always Free** | Always Free VM: 2 AMD micro instances (1 GB each) or Ampere A1 with 2 OCPU / 12 GB total; 200 GB block storage; 10 TB/month egress | Self-host MySQL 8 in Docker, or use the Always Free MySQL HeatWave DB system (50 GB) | Full VM, persistent block volume, always on; idle VMs may be reclaimed; home-region capacity can be unavailable | $0 | **Best long-term free option** |
| **Railway Free** | $5 monthly usage credit; 1 vCPU / 0.5 GB per service; services sleep after 5–10 minutes without traffic; no custom domain on Free | One-click MySQL is advertised, but managed databases may require the Hobby plan; verify at signup | 1 project, 3 services, 500 MB volume; one replica | $0 within the monthly credit | **Fastest demo**, but sleeping and plan limits |
| **Render Free** | Free web service: 0.1 CPU / 512 MB, 750 instance-hours/month, sleeps after 15 minutes | No free MySQL. Free PostgreSQL is 1 GB and expires 30 days after creation | Ephemeral filesystem; no persistent disk on Free; free web services can restart at any time | $0 for the web service | **Not suitable** for this MySQL + uploads design without an external database and object storage |
| **Azure for Students** | $100 credit for 12 months, 65+ always-free services, no credit card; App Service has a Free tier | Azure Database for MySQL Flexible Server consumes credit; it is not an always-free service | Managed and reliable; student subscription renews while enrolled | $0 upfront; usage draws on the $100 credit | **Best institutional option** if Azure is preferred |
| **Aiven** | n/a (database only) | Free MySQL tier retired; MySQL Developer is $5/month with 8 GB storage, always on. Free PostgreSQL is 1 GB but changes the engine | Managed backups and networking included | $5/month for MySQL | Not free for MySQL |
| **GitHub Student Developer Pack** | Bundle of partner offers and credits | Varies by partner | Requires student verification | Varies | Useful for credits, not a single hosting answer |

Sources:

- Oracle Always Free resources: <https://docs.oracle.com/en-us/iaas/Content/FreeTier/freetier_topic-Always_Free_Resources.htm>
- Railway pricing and plan limits: <https://railway.com/pricing>
- Render free-tier limitations: <https://render.com/docs/free>
- Azure for Students: <https://azure.microsoft.com/en-us/free/students/>
- Aiven MySQL free-tier retirement: <https://aiven.io/free-mysql-database>
- GitHub Student Developer Pack: <https://education.github.com/pack>

### 3.1 Recommendation

**For a permanent, genuinely $0 deployment, use Oracle Cloud Always Free.** Create one Ampere A1 VM
(2 OCPU / 12 GB is the free allotment; 1 OCPU / 6 GB is also valid), run the application and MySQL with
Docker Compose, and put Caddy in front for HTTPS. This is the only evaluated option that gives an
always-on JVM, a real MySQL database, persistent uploads and generous bandwidth without a monthly bill.

**For a quick course demo, Railway Free is the least effort.** Connect the repository, use the included
Dockerfile, add a MySQL service and a volume, and map the database variables. Accept that the service
sleeps, the free plan has no custom domain, and the $5 monthly credit must cover both the app and the
database.

**If the institution requires Azure, use Azure for Students.** Deploy the JAR to App Service and create
a small MySQL Flexible Server. Treat the $100 credit as a 12-month budget, not an indefinite free tier.

Do not choose Render Free for this application unless you replace local uploads with object storage and
obtain an external MySQL database. Its free filesystem is ephemeral and its free PostgreSQL expires.

## 4. Oracle Always Free deployment

### 4.1 Create the VM

1. Sign in to Oracle Cloud and choose the Always Free resources in your home region.
2. Create an Ubuntu 24.04 Ampere A1 instance. Allocate 2 OCPU / 12 GB if available, or 1 OCPU / 6 GB.
3. Use a 100 GB boot volume, upload an SSH public key and reserve a public IPv4 address.
4. Allow inbound TCP 80 and 443 in the VCN security list. Do **not** expose 3306 or 8080 publicly.
5. Connect with SSH and install Docker:

```bash
sudo apt-get update
sudo apt-get install -y ca-certificates curl gnupg
sudo install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg \
  | sudo gpg --dearmor -o /etc/apt/keyrings/docker.gpg
sudo chmod a+r /etc/apt/keyrings/docker.gpg
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] \
https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo $VERSION_CODENAME) stable" \
  | sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-compose-plugin
sudo usermod -aG docker "$USER"
```

Log out and back in so the group change applies.

### 4.2 Deploy the application

```bash
git clone <your-repository-url> opga
cd opga
cp .env.example .env
```

Edit `.env`:

```dotenv
MYSQL_ROOT_PASSWORD=<long-random-root-password>
MYSQL_PASSWORD=<long-random-app-password>
SECURE_COOKIES=true
```

`compose.yaml` reads `MYSQL_PASSWORD` and `MYSQL_ROOT_PASSWORD`; the application uses the non-root
`opga` user. Start the stack:

```bash
docker compose up -d --build
docker compose ps
docker compose logs -f app
```

Flyway creates the schema on the first start. The application should log
`Started OnlinePgAccommodationApplication`. The database is only reachable on the Compose network.

### 4.3 HTTPS with Caddy

Install Caddy on the host (not in the Compose network) and point a domain's A/AAAA record at the VM:

```caddyfile
opga.example.com {
    encode zstd gzip
    reverse_proxy 127.0.0.1:8080
}
```

```bash
sudo apt-get install -y caddy
sudo systemctl reload caddy
```

Caddy obtains and renews the certificate automatically. Set `SECURE_COOKIES=true` and restart the app
after HTTPS is working. Verify:

```bash
curl -I https://opga.example.com/
curl -I https://opga.example.com/uploads/
```

### 4.4 Backups

Back up both stateful pieces:

```bash
mkdir -p /home/ubuntu/backups
docker compose exec -T db mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" \
  --single-transaction pg_accommodation_java | gzip > /home/ubuntu/backups/db-$(date +%F).sql.gz
docker compose exec -T app tar czf - -C /app/uploads . > /home/ubuntu/backups/uploads-$(date +%F).tar.gz
```

Schedule both with cron, copy backups off the VM, and restore them in a rehearsal. A backup that has
never been restored is not a verified backup.

### 4.5 Oracle caveats

- Always Free Ampere capacity is not guaranteed in every region or availability domain. If you see an
  out-of-capacity error, try another availability domain or region.
- Oracle may reclaim an Always Free VM that stays below its idle thresholds over a seven-day window
  (CPU 95th percentile below 20%, network below 20%, and memory below 20% for A1 shapes). Monitor the
  instance or keep meaningful traffic on it.
- You are the database administrator. Apply MySQL updates, rotate passwords, restrict the firewall and
  test restores.
- Signup may require payment-method verification even though Always Free resources are not billed;
  check Oracle's current terms in your region.

## 5. Railway deployment (quick demo)

Railway's interface changes frequently; the stable steps are:

1. Create a Railway project and connect the GitHub repository. Railway detects the `Dockerfile`.
2. Add a MySQL service. If the Free plan does not permit a managed database, either upgrade to Hobby
   ($5/month including $5 of usage) or run MySQL as a second container with a volume.
3. Add a volume mounted at `/data` and set `UPLOAD_DIR=/data/uploads`.
4. Set `DB_URL`, `DB_USER`, `DB_PASS`, `SECURE_COOKIES=true` and `THYMELEAF_CACHE=true`. If Railway
   supplies a `mysql://user:pass@host:port/db` URL, convert it to
   `jdbc:mysql://host:port/db?useUnicode=true&characterEncoding=utf8&serverTimezone=UTC`.
5. Deploy. The public domain is generated by Railway; custom domains are not included on the Free plan.
6. Do not load the demo seed on a public URL. Create a private admin through a controlled database
   session instead.

Free-plan services sleep after 5–10 minutes without outbound traffic; the first request afterwards is
slower. The $5 monthly credit covers light usage only. Check the current plan limits before relying on
this for a graded demonstration.

## 6. Azure for Students deployment (outline)

1. Activate Azure for Students and confirm the $100 credit and subscription.
2. Create a resource group and a Linux App Service plan (Free F1 for a demo, or B1 if F1 is unavailable
   for the chosen region/runtime).
3. Create a Java 21 web app and deploy `target/opga.jar` with `az webapp deploy --type jar` or a GitHub
   Actions workflow. Set `WEBSITES_PORT=8080` if required by the runtime.
4. Create Azure Database for MySQL Flexible Server (Burstable B1ms is the smallest practical tier).
   Create the `pg_accommodation_java` database, allow the App Service outbound addresses, and force SSL.
5. Set `DB_URL`, `DB_USER`, `DB_PASS`, `UPLOAD_DIR`, `SECURE_COOKIES=true` in App Service configuration.
   App Service local storage is not a durable multi-instance upload store; for a demo it is acceptable,
   for production use Azure Blob Storage and adapt `StorageService`.
6. Monitor the credit burn rate. The database and always-on compute can exhaust $100 before 12 months.

## 7. Production checklist

- [ ] Strong, unique database passwords; application user is not `root`.
- [ ] `SECURE_COOKIES=true`; HTTPS redirect at the proxy; HSTS considered.
- [ ] Only 80/443 exposed; database and app port are private.
- [ ] `UPLOAD_DIR` on a persistent volume; restore tested.
- [ ] Automated database and upload backups, stored off the host.
- [ ] Demo seed not loaded; no known accounts.
- [ ] Flyway migration succeeds from an empty database.
- [ ] Logs reviewed for errors and secrets; no stack traces shown to users.
- [ ] `THYMELEAF_CACHE=true`.
- [ ] Resource limits and MySQL connection pool sized to the host.
- [ ] Monitoring/uptime check on `/` and a real listing page.
- [ ] Rollback plan: previous JAR and previous database backup.
- [ ] Terms of the chosen free tier re-checked; no assumption of perpetual free service.

## 8. Known deployment limitations

- Uploaded images are local files. A multi-instance deployment needs shared storage (S3-compatible or a
  network volume).
- HTTP sessions are in memory. Multiple instances need sticky sessions or Spring Session with Redis.
- The application has no actuator/health endpoint. A simple HTTP check on `/` is sufficient for a small
  deployment; add Spring Boot Actuator if richer probes are required.
- The local MariaDB 10.4 run logs a Hibernate unsupported-version warning because the MySQL connector
  reports an old server version. The application works, but production should use MySQL 8.0/8.4.
