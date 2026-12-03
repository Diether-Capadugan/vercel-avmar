# AVmar Bakery — Vercel deployment preparation

This copy contains initial deployment configuration for Vercel's PHP container
runtime using FrankenPHP.

## Important before production

1. Rotate the database password previously committed in an earlier revision,
   then configure DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD, and
   DB_SSL_CA_BASE64 in Vercel. Set DB_SSL_CA_BASE64 to the base64-encoded PEM
   CA certificate bundle supplied by the database provider. For example, in
   PowerShell, encode a downloaded `mysql-ca.pem` file with:

       [Convert]::ToBase64String([IO.File]::ReadAllBytes("mysql-ca.pem"))

   Copy the resulting single-line value into the Vercel environment variable,
   then redeploy.
2. Import the cleaned database schema/data into a managed MySQL service that
   allows connections from the deployed application.
3. The current PHP upload helpers still write to local folders. Vercel container
   files are temporary and are not shared across instances. Replace those
   helpers with persistent object storage before accepting real product,
   profile, or payment uploads.
4. PHP's default file-based sessions are not shared across Vercel instances.
   Configure a shared session store before relying on production logins.
5. Do not deploy the original local SQL dump, Git history, activity logs,
   customer profile photos, or payment proof images.
6. Test the full app locally with Docker before deploying.

## Local Docker test

From this folder, with Docker Desktop running:

    docker build -f Dockerfile.vercel -t avmarbakery .
    docker run --rm -p 8080:80 --env-file .env avmarbakery

Then open http://localhost:8080.

For local testing, create a `.env` file with your local XAMPP database settings.
Do not commit `.env`.

## Vercel

Import the sanitized project folder/repository into Vercel and use the Container
preset if prompted. Add the database environment variables in Project Settings,
then deploy. The project should receive the domain assigned in Vercel settings.
