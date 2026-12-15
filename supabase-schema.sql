-- Run once in Supabase SQL Editor on a new project. PostgreSQL replacement for motorcycle_monitoring.sql.
create extension if not exists pgcrypto;

create table public.profiles (
  id uuid primary key references auth.users(id) on delete cascade,
  name text not null,
  email text not null unique,
  phone text not null default '',
  address text not null default '',
  role text not null default 'user' check (role in ('admin','user')),
  created_at timestamptz not null default now()
);
create table public.motorcycles (
  id uuid primary key default gen_random_uuid(), name text not null,
  motor_type text not null, plate_number text not null unique,
  description text not null default '', daily_rate numeric(10,2) not null check (daily_rate >= 0),
  image text, status text not null default 'available' check (status in ('available','rented','maintenance')),
  created_at timestamptz not null default now()
);
create table public.rentals (
  id uuid primary key default gen_random_uuid(), user_id uuid not null default auth.uid() references public.profiles(id),
  motorcycle_id uuid not null references public.motorcycles(id), renter_name text not null,
  renter_email text not null, renter_phone text not null, renter_address text not null,
  start_at timestamptz not null, days integer not null check (days between 1 and 90),
  due_at timestamptz not null, daily_rate numeric(10,2) not null check (daily_rate >= 0),
  total_cost numeric(10,2) not null check (total_cost >= 0),
  status text not null default 'pending' check (status in ('pending','approved','rejected','returned')),
  returned_at timestamptz, created_at timestamptz not null default now()
);
create index rentals_user_id_idx on public.rentals(user_id);
create index rentals_status_idx on public.rentals(status);

-- Derive price and due time on the database; never trust values submitted by browser code.
create or replace function public.prepare_rental() returns trigger language plpgsql security definer set search_path=public
as $$ declare m public.motorcycles%rowtype;
begin
  if new.user_id <> auth.uid() then raise exception 'Cannot create a request for another user'; end if;
  select * into m from public.motorcycles where id=new.motorcycle_id;
  if not found or m.status <> 'available' then raise exception 'Motorcycle is not available'; end if;
  new.status := 'pending';
  new.daily_rate := m.daily_rate;
  new.total_cost := m.daily_rate * new.days;
  new.due_at := new.start_at + make_interval(days => new.days);
  return new;
end $$;
create trigger rentals_prepare before insert on public.rentals for each row execute function public.prepare_rental();

create or replace function public.is_admin() returns boolean language sql stable security definer set search_path=public
as $$ select exists(select 1 from public.profiles where id=auth.uid() and role='admin') $$;

create or replace function public.new_profile() returns trigger language plpgsql security definer set search_path=public
as $$ begin
  insert into public.profiles(id,name,email) values(new.id, coalesce(new.raw_user_meta_data->>'name','Renter'), new.email);
  return new;
end $$;
create trigger auth_user_profile after insert on auth.users for each row execute function public.new_profile();

alter table public.profiles enable row level security;
alter table public.motorcycles enable row level security;
alter table public.rentals enable row level security;
create policy "users view own profile and admins view all" on public.profiles for select to authenticated using (id=auth.uid() or public.is_admin());
create policy "admins manage profiles" on public.profiles for update to authenticated using (public.is_admin()) with check (public.is_admin());
create policy "signed in can view fleet" on public.motorcycles for select to authenticated using (true);
create policy "admins add motorcycles" on public.motorcycles for insert to authenticated with check (public.is_admin());
create policy "admins update motorcycles" on public.motorcycles for update to authenticated using (public.is_admin()) with check (public.is_admin());
create policy "renters view own rentals and admins view all" on public.rentals for select to authenticated using (user_id=auth.uid() or public.is_admin());
create policy "renters submit own pending requests" on public.rentals for insert to authenticated with check (
  user_id=auth.uid() and status='pending' and exists(select 1 from public.motorcycles m where m.id=motorcycle_id and m.status='available')
);

-- Only admins can transition rental state. This RPC keeps the motorcycle/rental change atomic.
create or replace function public.manage_rental(rental_id uuid, action text)
returns void language plpgsql security definer set search_path=public
as $$ declare r public.rentals%rowtype; m public.motorcycles%rowtype;
begin
  if not public.is_admin() then raise exception 'Admin access required'; end if;
  select * into r from public.rentals where id=rental_id for update;
  if not found then raise exception 'Rental record not found'; end if;
  select * into m from public.motorcycles where id=r.motorcycle_id for update;
  if action='approve' and r.status='pending' then
    if m.status <> 'available' then raise exception 'Motorcycle is not available'; end if;
    update public.rentals set status='approved' where id=r.id;
    update public.motorcycles set status='rented' where id=m.id;
  elsif action='reject' and r.status='pending' then
    update public.rentals set status='rejected' where id=r.id;
  elsif action='return' and r.status='approved' then
    update public.rentals set status='returned', returned_at=now() where id=r.id;
    update public.motorcycles set status='available' where id=m.id;
  else raise exception 'That rental action is not allowed'; end if;
end $$;
revoke all on function public.manage_rental(uuid,text) from public;
grant execute on function public.manage_rental(uuid,text) to authenticated;

-- After creating your account, promote it in SQL Editor with:
-- update public.profiles set role='admin' where email='you@example.com';
