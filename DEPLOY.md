# Zombie Type – build és deploy

## 1. Runner a Docker hoston (egyszer)
1. GitHubon: Settings → Developer settings → Fine-grained token, csak a `Rolyy97/Zombie-Type` repóra, jogosultság: **Administration: Read and write**.
2. A hoston:
   ```sh
   git clone https://github.com/Rolyy97/Zombie-Type.git && cd Zombie-Type/runner
   cp .env.example .env   # ACCESS_TOKEN = a fenti token
   docker compose up -d
   ```
3. A repó Settings → Actions → Runners alatt megjelenik `zombie-type-host` (címke: `zombie-type`).

A runner a hoston lévő `/var/run/docker.sock`-on keresztül indítja a konténereket. Ez gyakorlatilag root jog a hoston.

## 2. GitHub beállítások (egyszer)
- Settings → Environments → `cloudflare token`
- Secrets: `KUTYAFASZ` (Cloudflare tunnel token), `DB_PASS` (adatbázis jelszó), `ZT_SALT` (hosszú véletlen szöveg)
- Variables (opcionális): `ZT_ORIGINS` (alap `https://zombie.flongyo.com`)

## 3. Deploy
- Push a `main` ágra → build + deploy automatikusan. Kézzel: Actions → Build and deploy → Run workflow.
- PR-en csak build fut.
- Nyilvános elérés a Cloudflare Tunnelen át: a tunnel public hostname-je `http://web:80`-ra mutat, host port nincs.
- Az online ranglista adatbázisa (MariaDB) a `zombie-type_db-data` volume-ban marad meg a deployok között.
- Ha a volume egy korábbi próbálkozásból már létezik más jelszóval, a MariaDB nem veszi át az újat: ilyenkor (ha üres) a hoston `docker volume rm zombie-type_db-data`, aztán újra deploy.