# RoomReserve

Aplikasi web **Sistem Peminjaman Ruangan Gedung GKT & Laboratorium Gedung TI** berbasis **Laravel 13**, **PHP 8.3-FPM**, **Nginx**, dan **MySQL 8.0**, dilengkapi konfigurasi **Docker Compose** dan **Kubernetes (`k8s/`)**.

## Fitur & Role (RBAC)

- **Mahasiswa / Organisasi (`/mahasiswa`):** Ajukan, edit, batalkan, dan selesaikan peminjaman ruang GKT & Lab TI; pantau jadwal kelas sendiri dan kalender ruangan.
- **Dosen Pengampu (`/dosen`):** Setujui/tolak peminjaman ruang GKT yang beririsan dengan jadwal mengajar, serta ajukan peminjaman ruangan sendiri.
- **Kepala Laboratorium / Kalab (`/kalab`):** Setujui/tolak peminjaman Laboratorium Gedung TI yang dikelola.
- **BAAK (`/baak`):** Setujui/tolak peminjaman ruang GKT, kelola jadwal kuliah, master ruangan, dan akun mahasiswa (termasuk relasi kelas).
- **Admin Sistem (`/admin`):** Kelola akun staf (Dosen, Kalab, BAAK) dan lihat log aktivitas sistem.

### Akun Demo (Seeder Otomatis)
Seluruh akun seeder menggunakan kata sandi default: `password123`.

| Role | Email |
| :--- | :--- |
| Mahasiswa (Komting TI-5A) | `mahasiswa@roomreserve.ac.id` |
| Dosen Pengampu | `zuliarefendi@roomreserve.ac.id` |
| Kepala Laboratorium | `kasmawi@roomreserve.ac.id` |
| BAAK | `baak@roomreserve.ac.id` |
| Admin Sistem | `admin@roomreserve.ac.id` |

---

## Prasyarat

- **Git**
- **Docker Desktop** (Windows dengan WSL2 / macOS / Linux)
- *(Untuk mode Kubernetes)* Aktifkan **Docker Desktop → Settings → Kubernetes → Enable Kubernetes** (disarankan memilih metode provisioning **`kubeadm`** untuk RAM 4 GB).

> **Catatan:** Pilih salah satu mode (Docker Compose **atau** Kubernetes) agar penggunaan RAM tetap ringan. Database keduanya terpisah (volume `mysql_data` vs PVC `mysql-pvc`).

---

## Opsi 1: Menjalankan dengan Docker Compose

Cocok untuk pengembangan harian karena perubahan kode lokal langsung terlihat.

### 1. Clone & Siapkan `.env`
```powershell
git clone https://github.com/dicki1207/roomreserve.git
cd roomreserve
Copy-Item .env.example .env
```
Buka `.env`, pastikan konfigurasi database MySQL sudah diisi:


### 2. Build & Jalankan Container
```powershell
docker compose up -d --build
```
Migrasi database dan seeder akun/ruangan berjalan otomatis saat container pertama kali menyala.

### 3. Akses Layanan (Docker Compose)
- **Website RoomReserve:** `http://127.0.0.1:8088`
- **phpMyAdmin:** `http://127.0.0.1:8081`

### 4. Perintah Harian Docker Compose
```powershell
docker compose ps          # Cek status 4 container
docker compose stop        # Matikan sementara (data tetap aman)
docker compose start       # Nyalakan kembali
docker compose down        # Hapus container & network (data volume tetap aman)
```

---

## Opsi 2: Menjalankan dengan Kubernetes (`k8s/`)

### 1. Clone / Pull Repository
```powershell
git clone https://github.com/dicki1207/roomreserve.git
cd roomreserve
```

### 2. Buat File Secret Lokal (Tidak Ter-push ke Git)
File `k8s/02-secret.yaml` masuk `.gitignore` demi keamanan. Buat dari template:
```powershell
Copy-Item k8s\02-secret.yaml.example k8s\02-secret.yaml
```
Buka `k8s/02-secret.yaml` lalu isi `APP_KEY`, `DB_USERNAME`, `DB_PASSWORD`, dan `DB_ROOT_PASSWORD` (samakan dengan `.env` lokal Anda).

### 3. Build Image & Deploy ke Kubernetes
Pastikan `kubectl get nodes` sudah berstatus `Ready`, lalu jalankan:
```powershell
docker build -t roomreserve-app:v1 .
kubectl apply -f k8s/
```

### 4. Pantau Status Pod hingga `Running`
```powershell
kubectl get all,pvc,hpa -n roomreserve
```
Tunggu hingga seluruh Pod siap (`mysql` `1/1`, `phpmyadmin` `1/1`, `roomreserve-web` `2/2`).

### 5. Akses Layanan (Kubernetes)
- **Website RoomReserve:** `http://127.0.0.1:30088`
- **phpMyAdmin:** `http://127.0.0.1:30081`

### 6. Perintah Harian Kubernetes
```powershell
# Matikan sementara untuk hemat RAM (data DB di PVC tetap aman)
kubectl scale deployment mysql roomreserve-web phpmyadmin --replicas=0 -n roomreserve

# Nyalakan kembali
kubectl scale deployment mysql roomreserve-web phpmyadmin --replicas=1 -n roomreserve

# Uji scaling replika aplikasi (demo)
kubectl scale deployment roomreserve-web --replicas=2 -n roomreserve

# Update setelah git pull / perubahan kode
git pull origin main
docker build -t roomreserve-app:v1 .
kubectl apply -f k8s/
kubectl rollout restart deployment/roomreserve-web -n roomreserve

# Hapus total seluruh resource RoomReserve (termasuk PVC/data)
kubectl delete namespace roomreserve
```

---

## Struktur Konfigurasi Container & Orkestrasi

```text
roomreserve/
├── Dockerfile                 # Image PHP 8.3-FPM Alpine + Composer + OPcache
├── docker-compose.yml         # Orkestrasi lokal (app, nginx, mysql, phpmyadmin)
├── .dockerignore              # Filter file yang tidak ikut masuk image
├── docker/
│   ├── entrypoint.sh          # Auto wait-MySQL, migrate, & seed awal
│   ├── nginx/default.conf     # Konfigurasi Nginx untuk Docker Compose
│   └── php/custom.ini         # Timezone Asia/Jakarta & optimasi OPcache
└── k8s/
    ├── 00-namespace.yaml      # Namespace roomreserve
    ├── 01-configmap.yaml      # Env non-rahasia & Nginx sidecar config
    ├── 02-secret.yaml.example # Template Secret (salin ke 02-secret.yaml)
    ├── 03-pvc.yaml            # PersistentVolumeClaim MySQL & storage Laravel
    ├── 04-mysql.yaml          # Deployment & ClusterIP Service MySQL 8.0
    ├── 05-app-web.yaml        # Deployment (initContainer + app + nginx) & NodePort 30088
    ├── 06-phpmyadmin.yaml     # Deployment & NodePort 30081 phpMyAdmin
    └── 07-hpa.yaml            # HorizontalPodAutoscaler (1–3 replika)
```

## Keamanan

- File `.env` dan `k8s/02-secret.yaml` sudah tercantum di `.gitignore` agar kredensial tidak pernah ikut ter-push ke GitHub.
- Untuk deploy ke server produksi, gunakan password kuat, HTTPS/Ingress TLS, dan secret manager eksternal.
