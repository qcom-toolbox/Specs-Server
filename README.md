[![Java](https://img.shields.io/badge/Java-17%2F21-blue.svg?logo=java)](https://adoptium.net/) 
[![FreeBSD](https://img.shields.io/badge/FreeBSD-supported-red.svg?logo=freebsd)](https://www.freshports.org/java/openjdk17/) 
[![GhostBSD](https://img.shields.io/badge/GhostBSD-supported-3f5cff.svg?logo=ghost)](https://www.ghostbsd.org/) 
[![Linux](https://img.shields.io/badge/Linux-supported-green.svg?logo=linux)](https://openjdk.java.net/) 
[![macOS](https://img.shields.io/badge/macOS-supported-lightgrey.svg?logo=apple)](https://adoptium.net/) 
[![Windows](https://img.shields.io/badge/Windows-supported-blue.svg?logo=windows)](https://adoptium.net/) 
[![Arch Linux](https://img.shields.io/badge/Arch-Linux-blue.svg?logo=arch-linux)](https://archlinux.org/packages/?q=openjdk) 
[![Debian](https://img.shields.io/badge/Debian-supported-a80030.svg?logo=debian)](https://packages.debian.org/search?keywords=openjdk) 
[![Fedora](https://img.shields.io/badge/Fedora-supported-294172.svg?logo=fedora)](https://src.fedoraproject.org/rpms/java-17-openjdk) 
[![Gentoo](https://img.shields.io/badge/Gentoo-supported-54487a.svg?logo=gentoo)](https://packages.gentoo.org/packages/dev-java/openjdk)

---

# Specs Server

A website for the computers people send from [Specs](https://github.com/qcom-toolbox/Specs). Anyone can add theirs, without an account.

![The list of computers](img.png)

Every computer has its own page, and there are statistics for all of them.

![One computer](img_2.png)

## Install

You need PHP 7.4 or later with `mysqli`, and MySQL 5.7 or later or MariaDB.

1. Put the files in your web server's folder:

   ```bash
   git clone https://github.com/qcom-toolbox/Specs-Server.git specs
   ```

2. Create the database and its table:

   ```bash
   mysql -u root -p -e "CREATE DATABASE specs"
   mysql -u root -p specs < specs/sql/install.sql
   ```

3. Fill in `database.php`. For another port than 3306, give it as the fifth value of `new mysqli(...)`.

## Upgrade from the legacy version

1. Back up the database: `mysqldump -u root -p specs > specs_backup.sql`
2. Update the files. Keep your own `database.php`.
3. Run the upgrade:

   ```bash
   mysql -u root -p specs < sql/upgrade_legacy_to_v0.sql
   ```

Your computers stay, marked **Legacy**. Running it twice does no harm. Without step 3 the site still works, but it keeps only the basic fields of new reports.

## Send a computer

- **From the app:** open **File → Validate**, choose **Send to a URL** and enter the address of `receiver.php`, for example `http://127.0.0.1/specs/receiver.php`. **Add yours** on the website shows the exact address.
- **From a file:** choose **Save to a JSON file** in the app, then use the form on **Add yours**.

## Report formats

A report is JSON, sent with POST to `receiver.php`. Any client works with any server:

| | Legacy server | This server |
|---|---|---|
| **Legacy client** (before Specs 3.0.0) | As before | Accepted, marked Legacy |
| **v0 client** | Accepted, the basics are kept | Everything is kept |
| **Newer client** | Accepted, the basics are kept | Everything is kept, and fields it does not know are shown too |

The basic fields are the same in every format. Numbers may be sent as text. A report needs at least `os`, `cpu` or `gpu`.

```json
{
  "os": "Windows 11", "version": "10.0",
  "cpu": "AMD Ryzen 9 5950X", "cores": "16", "threads": "32",
  "gpu": "NVIDIA GeForce RTX 5070 Ti", "vram": "16303", "ram": "32665",
  "owner": "Alex", "denomination": "Gaming PC", "device": "desktop",

  "format": "v0",
  "details": {
    "client": { "name": "Specs", "version": "3.0.0" },
    "memory": { "slots": 4, "modules": [ { "bytes": 8589934592, "type": "DDR4", "manufacturer": "Corsair", "configuredMts": 3200 } ] }
  }
}
```

- `vram` and `ram` are in MB.
- `format` is what makes a report v0. Without it, `details` is ignored and the report counts as legacy.
- `details` can have `client`, `os`, `cpu`, `gpus`, `memory`, `board`, `drives`, `storage`, `displays`, `networks`, `battery` and `devices`. All are optional. The names are those of [Specs-API](https://github.com/qcom-toolbox/Specs-API/blob/main/src/main/java/com/qcomtoolbox/specsapi/Hardware.java); sizes are bytes and clocks are hertz.
- Serial numbers, network addresses and host names are removed, even if a client sends them, because the pages are public.
- The answer is JSON: `{"status": "ok", "format": "v0", "newestFormat": "v0", "saved": "full", "id": 12, "url": "view.php?id=12"}`, or `{"status": "error", "message": "..."}` with code 400 or 500. `saved` is `basic` when the database has not been upgraded.

## Tests

`php tests/run.php http://127.0.0.1:8080 upgraded` tests a running server. It adds reports, so use a test database.

## Licence

MIT. See [LICENSE](LICENSE), and [THIRD-PARTY-LICENSES](THIRD-PARTY-LICENSES) for the logos.
