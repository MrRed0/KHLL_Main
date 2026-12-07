# Deployen naar TransIP

| Branch    | Gaat naar                        |
|-----------|----------------------------------|
| `master`  | live site (www.jouwdomein.nl)    |
| `develop` | staging (test.jouwdomein.nl)     |

Elke push naar een van deze branches bouwt de site via GitHub Actions en zet hem via SSH op TransIP.
Data (`database/database.sqlite`), uploads (`storage/`) en `.env` op de server worden **nooit** overschreven.

## Dagelijks werken

```bash
git checkout develop
# ... features bouwen ...
git push                      # -> staging wordt bijgewerkt, test het daar

git checkout master
git merge develop
git push                      # -> live site wordt bijgewerkt
git checkout develop
```

Voortgang/fouten zie je op GitHub onder het tabblad **Actions**.

---

## Eenmalige installatie

### 1. Back-up van WordPress
In het TransIP-controlepaneel → Webhosting → je domein:
- **Back-ups**: maak/download een back-up, of
- download de map `www` via SFTP én exporteer de WordPress-database via **phpMyAdmin**.

### 2. SSH aanzetten en sleutel aanmaken
1. Controlepaneel → Webhosting → **SSH** → aanzetten. Noteer host (bv. `<gebruiker>.ssh.transip.me`) en gebruikersnaam.
2. Maak lokaal een sleutel speciaal voor deploys (PowerShell):
   ```powershell
   New-Item -ItemType Directory -Force $HOME\.ssh
   ssh-keygen -t ed25519 -f $HOME\.ssh\khll_deploy -N '""' -C "github-deploy"
   ```
3. Plak de inhoud van `khll_deploy.pub` in het controlepaneel bij **SSH-sleutels**.
4. Test: `ssh -i $HOME\.ssh\khll_deploy <gebruiker>@<host>` en kijk met `ls -la` en `pwd` hoe je mappen heten (meestal `www`).
5. Check de PHP-versie: `php -v` (moet 8.2 of hoger zijn). Is het lager, zet dan bij stap 7 de variable `PHP_BIN` (bv. `php8.3`), en zet ook in het controlepaneel de PHP-versie van de site op 8.3.

### 3. Mappen aanmaken op de server
```bash
mkdir -p ~/apps/khll-production ~/apps/khll-staging
```

### 4. `.env` op de server zetten
Voor beide mappen: kopieer `deploy/env.production.example` naar de server als `.env` en pas `APP_URL` aan.
Voor staging ook `APP_ENV=staging`. Laat `APP_KEY=` leeg, die wordt bij de eerste deploy automatisch gemaakt.
```bash
nano ~/apps/khll-production/.env
nano ~/apps/khll-staging/.env
```

### 5. GitHub secrets instellen
GitHub → repo → **Settings → Secrets and variables → Actions → New repository secret**:

| Secret            | Waarde                                                   |
|-------------------|----------------------------------------------------------|
| `SSH_HOST`        | bv. `<gebruiker>.ssh.transip.me`                         |
| `SSH_USER`        | je SSH-gebruikersnaam                                     |
| `SSH_PRIVATE_KEY` | volledige inhoud van `khll_deploy` (de privé-sleutel)    |
| `PROD_PATH`       | volledig pad, bv. `/home/<gebruiker>/apps/khll-production` (zie `pwd`) |
| `STAGING_PATH`    | bv. `/home/<gebruiker>/apps/khll-staging`                |

Optioneel onder het tabblad **Variables**: `PHP_BIN` = `php8.3` (alleen nodig als `php -v` te oud is).

### 6. Eerste deploy
Push de workflow naar `develop` en daarna naar `master`. Kijk in **Actions** of beide groen worden.

### 7. WordPress vervangen door de nieuwe site
Pas doen als stap 6 groen is. De oude map wordt hernoemd, niet verwijderd, dus je kunt altijd terug:
```bash
cd ~
mv www www-wordpress-oud
ln -s ~/apps/khll-production/public www
```
Staging: maak in het controlepaneel het subdomein `test` aan, kijk welke map het krijgt, en vervang die map
op dezelfde manier door een symlink naar `~/apps/khll-staging/public`.

**Terugdraaien:** `rm www && mv www-wordpress-oud www`

### 8. Gegevens overzetten (optioneel)
Wil je je lokale agenda-items en admin-account meenemen, upload dan eenmalig je lokale database:
```powershell
scp -i $HOME\.ssh\khll_deploy database\database.sqlite <gebruiker>@<host>:apps/khll-production/database/
```

### 9. Opruimen
Werkt alles een paar weken goed, verwijder dan `www-wordpress-oud` en de WordPress-database in het controlepaneel.
