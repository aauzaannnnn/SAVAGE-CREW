# Panduan Bot Telegram + AI (Gemini) PAIS

Alur: orang chat bot di Telegram → Telegram mengirim pesan ke **ngrok** → ngrok meneruskan ke **PAIS di laptop** → PAIS mengambil data aset → **Gemini** menyusun jawaban → bot membalas.

Siapa pun boleh bertanya ke bot (mahasiswa, dosen, dll.): barang apa saja yang ada, mana yang tersedia, dan kalau sedang dipinjam sampai kapan. Bot **tidak** menyebut nama/NIM peminjam ke penanya umum, dan peminjaman tetap dilakukan langsung ke staff.

Semua perintah di bawah dijalankan di PowerShell dari folder `C:\xampp\htdocs\01_Proter\pais`.

---

## 1. Buat bot baru di BotFather

1. Di Telegram, buka **@BotFather** → kirim `/newbot`.
2. Isi **nama bot** (bebas, mis. `Asisten Aset D3 SIA`), lalu **username** yang berakhiran `bot` (mis. `AsetD3SiaBot`).
3. BotFather memberi **token** (bentuknya `1234567890:AAH...`). Jangan dibagikan ke siapa pun.
4. Buka file `.env`, ganti dua baris ini:
   ```
   TELEGRAM_BOT_TOKEN=token_dari_botfather
   TELEGRAM_BOT_USERNAME=username_bot_tanpa_@
   ```
5. Jalankan:
   ```powershell
   C:\xampp\php\php.exe artisan config:clear
   ```
6. (Opsional) Di BotFather: `/setdescription` dan `/setuserpic` untuk deskripsi & foto bot.

Setelah ganti bot, **Telegram staff harus dihubungkan ulang**: buka halaman **Reminder** atau **Pengaturan** → scan QR → tekan Start di bot baru.

## 2. ngrok (supaya laptop bisa dihubungi Telegram dari internet)

ngrok di laptop ini: `C:\Users\pc\Downloads\ngrok.exe` versi **3.39.1** (sudah versi terbaru) dan **authtoken sudah terpasang**.

1. Login ke **dashboard.ngrok.com** → menu **Domains** → klaim **domain statis gratis** (mis. `namabebas.ngrok-free.app`). Dengan domain statis, alamatnya tidak berubah setiap ngrok dinyalakan ulang.
2. Nyalakan ngrok (biarkan jendelanya tetap terbuka):
   ```powershell
   C:\Users\pc\Downloads\ngrok.exe http --url=namabebas.ngrok-free.app 80
   ```
3. Tes di HP pakai **data seluler**: buka `https://namabebas.ngrok-free.app/01_Proter/pais/public` → harus muncul halaman login PAIS.
   Bonus: karena sudah https, scan kamera di HP langsung jalan tanpa pengaturan `chrome://flags`.

## 3. API key Gemini (pakai akun Google kamu sendiri)

1. Buka **aistudio.google.com**, login dengan email Google kamu.
2. Klik **Get API key** → **Create API key** → salin key-nya.
3. Tempel di `.env`:
   ```
   GEMINI_API_KEY=key_kamu
   ```
4. Cek nama model yang tersedia di AI Studio. Default di PAIS `gemini-2.5-flash`; kalau sudah ada versi lebih baru (mis. `gemini-3-flash`), ganti `GEMINI_MODEL=`.
5. Tes dari terminal, tanpa Telegram:
   ```powershell
   C:\xampp\php\php.exe artisan config:clear
   C:\xampp\php\php.exe artisan ai:tes "proyektor ada yang kosong?"
   ```

Catatan: di tier gratis Google boleh memakai isi percakapan untuk melatih modelnya. Karena itu PAIS hanya mengirim data aset ke Gemini, bukan identitas peminjam (kecuali saat staff yang bertanya).

## 4. Sambungkan bot ke ngrok (webhook)

1. Isi di `.env` (ganti `namabebas` dengan domain kamu):
   ```
   TELEGRAM_WEBHOOK_URL=https://namabebas.ngrok-free.app/01_Proter/pais/public/telegram/webhook
   ```
   `TELEGRAM_WEBHOOK_SECRET` sudah terisi kode acak, biarkan.
2. Pasang webhook:
   ```powershell
   C:\xampp\php\php.exe artisan config:clear
   C:\xampp\php\php.exe artisan telegram:webhook
   ```
3. Chat bot kamu: `/start`, lalu tanya mis. "kamera dipinjam sampai kapan?".
4. Kalau tidak dibalas:
   ```powershell
   C:\xampp\php\php.exe artisan telegram:webhook info
   ```

Yang harus menyala agar bot jalan: **Apache + MySQL (XAMPP)**, **ngrok**, dan **penjadwal** (`php artisan schedule:work`, untuk notifikasi telat & rekap pagi).

Mau kembali ke mode tanpa ngrok: `php artisan telegram:webhook hapus`, lalu kosongkan `TELEGRAM_WEBHOOK_URL` di `.env`. Bot akan mengambil pesan tiap 10 detik lewat penjadwal (tetap bisa dijawab AI).

## Perintah di bot

| Perintah | Untuk | Isi |
|---|---|---|
| `/start` | semua | sapaan + contoh pertanyaan |
| `/aset` | semua | daftar aset yang tersedia per kategori |
| `/reset` | semua | mulai obrolan baru (AI lupa obrolan sebelumnya) |
| `/telat` | staff | daftar aset terlambat + nama peminjam |
| pertanyaan bebas | semua | dijawab asisten AI dari data PAIS |

## Kanal notifikasi staff

Di halaman **Reminder** → **Kirim notifikasi lewat**: pilih **Telegram**, **WhatsApp**, atau **Email**.

- **Telegram**: scan QR di halaman itu.
- **WhatsApp**: isi nomor staff + `WA_GATEWAY_TOKEN` di `.env` (gateway Fonnte, fonnte.com).
- **Email**: isi email staff + akun SMTP di `.env` (`MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD` = *App Password* Gmail, `MAIL_FROM_ADDRESS`).

Tombol **Kirim pesan tes** untuk memastikan kanalnya jalan.
