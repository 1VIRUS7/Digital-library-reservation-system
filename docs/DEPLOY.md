# Put the library website on the internet

Three ways, from the easiest to the most permanent. All three use this repository as it is.

| | **A. Render** (recommended) | **B. InfinityFree** | **C. Codespaces, public port** |
|---|---|---|---|
| Cost | Free, no credit card | Free, no credit card | Free hours of your GitHub account |
| Your work | Sign in with GitHub, press 3 buttons | Make an account, upload the files, import the SQL | Start the codespace, make port 8080 public |
| Address | `https://digital-library-xxxx.onrender.com` | `https://yourname.infinityfreeapp.com` | Changes every time, works only while the codespace runs |
| Updates | By itself on every push to `main` | Upload the changed files again | Pull in the codespace |
| Data | Starts clean (sample data) after each restart | Kept | Kept in the codespace |
| Speed | Sleeps after 15 min without visitors, the first visit then waits about 1 minute | Always on | Stops after 30 min without activity |

The test accounts are the same everywhere: `admin@library.test` / `Admin@123`, `librarian@library.test` / `Librarian@123`, `student@library.test` / `Student@123`. Anyone who knows them can log in, so do not put real personal data in an online demo.

---

## A. Render (recommended, about 5 minutes the first time)

Render runs `deploy/Dockerfile`: one container with Ubuntu 24.04, PHP 8.3, Apache and MariaDB 10.11. Each time it starts, it imports `sql/database.sql`, so the demo always begins with the sample data and dates relative to today. The settings are in `render.yaml` (free plan, Frankfurt, the closest region to Egypt).

1. Open <https://dashboard.render.com/register> and choose **GitHub** to sign up with your GitHub account. No credit card is needed for the free plan.
2. In the Render dashboard press **New +** (top right) and choose **Blueprint**.
3. Under **Connect a repository**, press **Configure GitHub** (or **Connect GitHub**), choose **Only select repositories**, pick `1VIRUS7/Digital-library-reservation-system` and press **Install** / **Save**. Back in Render, press **Connect** next to the repository.
4. Render reads `render.yaml` and shows one service, **digital-library** (Free). Type any name for the Blueprint (for example `library`) and press **Deploy Blueprint** (or **Apply**).
5. Wait for the first build, about 5 to 8 minutes. The log ends with `The library website is starting on port 10000` and the status turns **Live**.
6. Open the address shown at the top of the service page (`https://digital-library-....onrender.com`). That is the address to share.

Good to know:

- **Updates are automatic.** Every push to `main` (from GitHub Desktop, VS Code or Codespaces) builds and publishes the new version in a few minutes.
- **Sleeping.** On the free plan the site sleeps after 15 minutes without visitors. The next visitor sees a Render loading page for about a minute, then the site. Open it a few minutes before you present it.
- **Data.** Books, loans or accounts added online disappear when the site restarts or sleeps, because each start imports the sample data again. That is on purpose for a demo. If you want to keep the data, use B (InfinityFree), or give Render an outside MySQL database: in the service, **Environment** > add `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`. The start script then skips the built-in database and imports the tables into that one the first time.
- **Free hours.** 750 hours a month, more than one site running all month.
- **Logs.** The **Logs** tab of the service shows the PHP and Apache messages.
- If Render says the Blueprint is not valid, make the service by hand instead: **New +** > **Web Service** > pick the repository > **Language: Docker**, **Dockerfile Path:** `./deploy/Dockerfile`, **Instance Type: Free** > **Deploy Web Service**.

Try the same container on your own computer (needs Docker Desktop):

```bat
docker build -f deploy/Dockerfile -t library .
docker run --rm -p 8080:10000 library
```

then open <http://localhost:8080>.

---

## B. InfinityFree (always on, data is kept)

InfinityFree is a free PHP + MySQL host (PHP 8.3, phpMyAdmin, free https). It has no Git, so you upload the files.

1. **Account.** Sign up at <https://www.infinityfree.com>, then **Create Account** (hosting account): pick a free subdomain such as `group46-library.infinityfreeapp.com`. Wait until the account is **Active**.
2. **Database.** In the account's **Control Panel** open **MySQL Databases**, create a database called `library`. Write down the 4 values it shows: **MySQL Hostname** (like `sql123.infinityfree.com`), **MySQL DB Name** (like `if0_12345678_library`), **MySQL Username** (like `if0_12345678`) and the **MySQL Password** (the account password: *Account > Show / Hide* next to the password).
3. **Import the tables and the books.**
   1. Open `sql\database.sql` in Notepad and delete these 3 lines near the top (InfinityFree gives you a database already, and does not let you create one):

      ```sql
      CREATE DATABASE IF NOT EXISTS library_db
        CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
      USE library_db;
      ```

      Save it as a copy, for example `database-online.sql` (do not commit the copy).
   2. In the control panel, next to the database, press **Admin** (phpMyAdmin) > **Import** > choose `database-online.sql` > **Import**. It creates the 9 tables with 1,023 books.
4. **Database settings.** Copy `includes\db.local.example.php` to `includes\db.local.php` and fill in the 4 values from step 2. (`db.local.php` is in `.gitignore`, so the password never goes to GitHub.)
5. **Upload the files.** Open **Online File Manager** (or connect with FileZilla to the FTP details on the account page) and upload everything in the project folder **into `htdocs`**, so that `htdocs/index.php` exists. You can leave out `.git`, `.devcontainer`, `deploy`, `docs`, `tests` and the `.md` files. The covers folder `assets/uploads/covers` has about 1,000 small images; FileZilla is the fastest way.
6. Open `https://group46-library.infinityfreeapp.com`. If you see "Cannot connect to the database", check the 4 values in `db.local.php`.

To update the site later, upload the files you changed (and import the SQL again only if `sql/database.sql` changed).

---

## C. GitHub Codespaces with a public port (quick sharing)

1. On the repository page: **Code** > **Codespaces** > **Create codespace on main** (or open the one you have). After pulling a new version, run `bash .devcontainer/reset-db.sh` once in the terminal.
2. In the **PORTS** tab, right-click port **8080** > **Port Visibility** > **Public**.
3. Copy the address of port 8080 (it ends in `-8080.app.github.dev`) and share it. It works while the codespace is running, and stops when the codespace stops (30 minutes without activity).
