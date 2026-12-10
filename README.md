# Benle Kal

Kapalı gruplar (sınıf, arkadaş grubu, ekip) için sade ve güvenli anonim mesajlaşma uygulaması.

## Özellikler

- **Gerçek Gizli Mesajlaşma:** Kullanıcılar yalnızca kendilerine gelen anonim mesajları ve kendi gönderdikleri mesajları görür. Başkalarına gönderilen mesajlar herkese açık listelenmez.
- **Tek Ekran Kullanıcı Paneli:** Sol panelde Gelen Kutusu (okunmamış sayacıyla) ve canlı aranabilir kişi listesi; sağda seçili kişiye gizli mesaj yazma (karakter sayacı + `Ctrl+Enter`) ve ona gönderilen mesajlar.
- **Tek Ekran Yönetici Paneli:** Özet sayaçlar, sekmeli Kullanıcılar / Mesajlar görünümü, modal üzerinden kullanıcı ekleme/düzenleme, otomatik giriş kodu üretme ve tek tıkla kopyalama, tek kutuda arama, kullanıcı ve mesaj silme, yönetici kodu değiştirme.
- **Güvenlik & Sağlamlık:** PDO prepared statements (`utf8mb4`), CSRF koruması, oturum sabitleme koruması, giriş hız sınırlama (brute-force), PRG (Post-Redirect-Get) yönlendirme, Türkçe karakter uyumlu biçimlendirme ve Bootstrap bağımlılığı olmayan **Noir Minimal** arayüz.

## Gereksinimler

- **PHP 8.0+** (`pdo_mysql`, `mbstring`)
- **MySQL 5.7+ / MariaDB 10.3+**
- Apache, Nginx veya yerel geliştirme için PHP dahili sunucusu (`php -S`)

## Kurulum

1. Depoyu klonlayın ve web sunucunuzun kök dizinine yerleştirin.
2. `database.sql` dosyasını MySQL/MariaDB veritabanınıza içe aktarın:
   ```bash
   mysql -u root -p < database.sql
   ```
3. Gerekirse `config.php` dosyasındaki veritabanı bilgilerini güncelleyin (veya `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` ortam değişkenlerini tanımlayın).
4. Varsayılan yönetici giriş kodu: `admin123` (ilk girişte üst bardaki **Yönetici Kodu** butonundan değiştirin).

### Eski Veritabanından Yükseltme

Daha önceki sürümden geçiş yapıyorsanız mevcut `messages` tablosuna yeni sütunları ekleyebilirsiniz:

```sql
ALTER TABLE messages
  ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message,
  ADD COLUMN deleted_by_sender TINYINT(1) NOT NULL DEFAULT 0 AFTER is_read,
  ADD COLUMN deleted_by_receiver TINYINT(1) NOT NULL DEFAULT 0 AFTER deleted_by_sender;
```

## Dosya Yapısı

```text
├── config.php              # PDO MySQL bağlantısı ve uygulama sabitleri
├── database.sql            # utf8mb4 veritabanı şeması ve varsayılan yönetici
├── index.php               # Giriş ekranı
├── logout.php              # CSRF korumalı güvenli çıkış
├── includes/
│   ├── bootstrap.php       # Oturum, CSRF, flash mesajlar, rate-limit ve yardımcılar
│   └── layout.php          # Ortak HTML başlık, toast ve alt bilgi şablonları
├── assets/
│   ├── css/app.css         # Noir Minimal tasarım sistemi
│   └── js/app.js           # Canlı arama, karakter sayacı, modal ve kopyalama
├── user/
│   └── index.php           # Tek ekran kullanıcı paneli
└── admin/
    └── index.php           # Tek ekran sekmeli yönetici paneli
```

## Lisans

MIT Lisansı — ayrıntılar için `LICENSE` dosyasına bakın.
