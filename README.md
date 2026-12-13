# Retail Sales Management System

A web app for searching and editing retail transactions stored across PostgreSQL and MongoDB. Shared-record changes are synchronized by an application-level replication protocol.

The project uses Angular, PHP 8.4 with Symfony, PostgreSQL, MongoDB, and Docker Compose. The assignment data is included at `data/retail_transactions.csv`.

## Start the application

From the project root, run:

```sh
docker compose up --build -d
docker compose exec -e APP_ENV=prod -e APP_DEBUG=0 backend php bin/console app:import-csv /app/data/retail_transactions.csv
```

Open the app at <http://localhost:4200>. The API is at <http://localhost:8000/api>.

To stop the services:

```sh
docker compose down
```
