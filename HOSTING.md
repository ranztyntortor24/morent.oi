# Publish MotoMonitor on GitHub Pages

GitHub Pages serves static sites and cannot execute PHP. This version uses a browser frontend (HTML/CSS/JavaScript) and Supabase for hosted authentication and PostgreSQL data. See [GitHub's Pages guide](https://docs.github.com/en/pages/getting-started-with-github-pages/creating-a-github-pages-site) and [Supabase JavaScript setup](https://supabase.com/docs/reference/javascript/installing).

## 1. Create the database and authentication backend

1. Create a Supabase project and save its project URL and publishable key.
2. In **SQL Editor**, run `supabase-schema.sql` from this repository.
3. In **Authentication → URL Configuration**, add the exact GitHub Pages site URL as the Site URL and an allowed redirect URL. For a project repository, use `https://USERNAME.github.io/REPOSITORY/`.
4. Keep email confirmation enabled for public signups. Set up the project's email provider before relying on confirmation emails.

## 2. Connect the frontend

1. Edit `config.js` (or copy `config.js.example` over it).
2. Set `supabaseUrl` and `supabaseAnonKey` to the Supabase project URL and publishable key. The browser key is public by design; RLS policies protect database access. **Never use the `service_role` or secret key in this file.**
3. Commit `config.js` with those public values so GitHub Pages can connect. Do not add private credentials or customer records to the repository.
4. Create an account at the site. In Supabase SQL Editor, promote that account to admin with the commented `update public.profiles ...` command at the bottom of `supabase-schema.sql`, replacing the email.

## 3. Publish

Push the site files to a GitHub repository. In **Settings → Pages**, choose **Deploy from a branch**, select `main` and `/ (root)`. Wait for the Pages deployment, then open the displayed URL. For a custom domain, configure it in Pages after registering the domain.

## Current conversion scope

The JavaScript app implements sign-in, registration, dashboard, fleet listing and creation, availability changes, rental requests, admin approval/rejection/return, and account role management. Admin role changes and rental state transitions are guarded by Supabase row-level security and a database function. The former PHP files remain in the repository as reference and are not used by GitHub Pages.

Motorcycle image upload and profile editing are not yet included in this static version. Add those through Supabase Storage and carefully scoped policies before enabling uploads. Review RLS policies and test with separate renter/admin accounts before using real customer information.
