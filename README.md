# MotoMonitor

Static HTML, CSS and JavaScript motorcycle rental app with Supabase Auth and PostgreSQL. The frontend can be published on GitHub Pages; no XAMPP/PHP server is needed for the live site.

## Setup

1. Create a Supabase project.
2. Run [`supabase-schema.sql`](supabase-schema.sql) in Supabase SQL Editor.
3. Edit `config.js` and fill in the project's URL and publishable key from Supabase **Project Settings → API**. Never use a `service_role`/secret key in browser code. Commit this public configuration so Pages can load it.
4. In Supabase Authentication settings, add the GitHub Pages URL to the allowed redirect/site URLs. For a project repo, it is `https://USERNAME.github.io/REPOSITORY/`.
5. Create your account through the app, then promote it to admin in SQL Editor using the commented SQL statement at the bottom of `supabase-schema.sql`.
6. Push the files to GitHub. In **Settings → Pages**, select **Deploy from a branch**, choose `main` and `/ (root)`. The app will be at `https://USERNAME.github.io/REPOSITORY/`.

See [HOSTING.md](HOSTING.md) for detailed setup and security notes. Do not commit `config.js` or real customer data.

The prior PHP/MySQL source files are retained in this repository for reference; GitHub Pages serves `index.html` and does not run those PHP files.
