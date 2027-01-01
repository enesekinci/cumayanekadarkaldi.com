# cumayanekadarkaldi.com

## Proje Özeti
Kullanıcının iline göre sıradaki vakte, iftara ve cumaya kalan süreyi gösteren, SEO odaklı Laravel uygulaması. Ana sayfada cuma günü vakit girene kadar cuma, diğer zamanlarda sıradaki vakit öne çıkar.

## Teknik Stack
- **Framework:** Laravel 13 (PHP 8.3)
- **DB:** Kullanılmaz; site veritabanı kapalıyken de çalışmalı
- **Rendering:** Blade SSR (minimal JS)
- **API:** Diyanet vakitleri: ezanvakti.imsakiyem.com, yedek ezanvakti.emushaf.net
- **Cache:** Dosya, yazılamazsa bellek (`CACHE_STORE=failover`, 75 günlük veri); oturum tutulmaz (`SESSION_DRIVER=array`)
- **i18n:** Laravel Localization (TR / EN)

## Dosya Yapısı
```
app/
  Http/
    Middleware/SetLocale.php   # Locale middleware
    Controllers/
      FridayController.php     # Ana controller
  Services/
    VisitorCity.php            # Ziyaretçinin ili: bütün sayfalar buradan alır
    PrayerTimeService.php      # Diyanet vakitleri (iki kaynak) + cache
    LocationService.php        # IP bazlı konum tespiti
    CityLocator.php            # Koordinattan en yakın il
    ExpiredCacheCleaner.php    # Süresi dolan önbellek dosyalarını siler
lang/
  tr/messages.php              # Türkçe metinler
  en/messages.php              # İngilizce metinler
resources/views/
  layouts/app.blade.php        # Ana layout + CSS + dil switcher
  home.blade.php               # Ana sayfa
  city.blade.php               # Şehir bazlı SEO sayfası
  widget.blade.php             # Embed widget
routes/web.php                 # Route tanımları
tests/Feature/FridayTimeTest.php
```

## Önemli Route'lar
| Route | Açıklama |
|-------|----------|
| `GET /` | Ana sayfa (TR, IP'den şehir tahmini) |
| `GET /{city}-cuma-saati` | Şehir sayfası (TR) |
| `GET /en` | Ana sayfa (EN) |
| `GET /en/{city}-friday-time` | Şehir sayfası (EN) |
| `GET /{city}-namaz-vakitleri`, `/en/{city}-prayer-times` | Namaz vakitleri ve geri sayım |
| `GET /{il}-{ilce}-namaz-vakitleri` | İlçe sayfası (yalnızca TR; iftar ve cuma saati aynı sayfada) |
| `GET /{city}-iftar-vakti`, `/en/{city}-iftar-time` | İftar ve Ramazan imsakiyesi |
| `GET /namaz-vakitleri`, `/iftar-vakitleri`, `/cuma-saatleri` | Ziyaretçinin ilinin vakitleri ve il listesi |
| `GET /dini-gunler`, `/kible-yonu`, `/rehber/{slug}` | Bilgi sayfaları (yalnızca TR) |
| `GET /ucretsiz-api` | Genel API belgesi |
| `GET /api/v1/times?city=&days=`, `/api/v1/cities` | Genel API (dakikada 60 istek, atıf şartlı) |
| `GET /sitemap.xml` | Site haritası |
| `GET /api/friday-time?city={city}` | JSON API |
| `GET /widget/{city}` | Embed widget (TR) |
| `GET /en/widget/{city}` | Embed widget (EN) |

## Her Yıl Güncellenecekler
`config/site.php` içindeki `ramadan` ve `holy_days` tarihleri Diyanet takvimine göre yıllık girilir (şu an yalnızca 2027).

## İlçeler
`config/districts.php` Diyanet listesinden `php artisan districts:sync` ile üretilir; elle değiştirilmez. Kaynakta hatalı yazılan adlar komuttaki `NAME_FIXES` ile düzeltilir.

## Cache Stratejisi
- Günler `prayer_days_v2_{city}` anahtarında tarih bazlı saklanır; 10 günden az veri kalınca yenilenir.
- API hata verirse eldeki günler kullanılır, 5 dakika sonra tekrar denenir. Boş yanıt saklanmaz.

## Konum Tespiti
`VisitorCity` ana sayfa, menü sekmeleri (`/namaz-vakitleri`, `/iftar-vakitleri`, `/cuma-saatleri`) ve `/kible-yonu` için ortaktır. Seçici `partials/city-picker` ile üst bölümde durur. İl sayfaları adresteki ili gösterir.

1. `?city=` seçimi (30 gün `city` çerezinde hatırlanır)
2. Tarayıcı konumu: en yakın il tarayıcıda hesaplanır, koordinat sunucuya gitmez
3. Cloudflare konum başlıkları (`CF-Region`, `CF-IPCity`; "Add visitor location headers" açıksa)
4. `CF-Connecting-IP` ile ipinfo.io → ip-api.com → ipapi.co (sonuç 7 gün cache'lenir)
5. Varsayılan: İstanbul

## SEO Özellikleri
- Şehir bazlı canonical URL'ler
- Schema.org Event structured data (JSON-LD)
- Optimize edilmiş `<h1>` ve meta description
- SSR ile anlık yükleme
- Çok dilli şehir sayfaları

## Widget Kullanımı
```html
<iframe src="https://cumayanekadarkaldi.com/widget/bursa" width="100%" height="120" style="border:none; border-radius:0.5rem;"></iframe>
```
Şehir sayfalarında otomatik embed kodu ve önizleme bulunur.

## Haftalık Vakitler
Şehir sayfalarında önümüzdeki 30 günün namaz vakitleri tablo halinde gösterilir. Bugünün satırı sarıyla vurgulanır.

## Geliştirme Komutları
```bash
php artisan serve
php artisan test
php artisan view:clear
php artisan route:clear
```

## Forge Deployment Notu
- `APP_URL` domain'e göre ayarlanmalı
- `php artisan optimize` çalıştırılabilir
- `storage/` dizini yazılabilir olmalı
