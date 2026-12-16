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
- Settings → Environments → `production`
- Secrets: `DB_PASS` (adatbázis jelszó), `ZT_SALT` (hosszú véletlen szöveg)
- Variables (opcionális): `APP_PORT` (alap 8080), `APP_BIND` (alap 127.0.0.1), `ZT_ORIGINS` (pl. `https://zombie.domain.hu`)

## 3. Deploy
- Push a `main` ágra → build + deploy automatikusan. Kézzel: Actions → Build and deploy → Run workflow.
- PR-en csak build fut.
- Az app a hoston `APP_BIND:APP_PORT` címen figyel; a subdomaint és a HTTPS-t a host reverse proxyja irányítja ide.
- Az adatbázis a `zombie-type_db-data` volume-ban marad meg a deployok között.
