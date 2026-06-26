# Cotonti CMF — Kapsamlı Analiz Raporu

**Tarih:** 26 Haziran 2026  
**Kapsam:** Çekirdek mimari, Forum modülü, Page modülü, şablon motoru (CoTemplate), Symfony/Twig değerlendirmesi, geliştirme fizibilitesi

---

## 1. Symfony Kullanılıyor mu? — Kesin Cevap: HAYIR

Sistemde **hiçbir framework yok**. Kanıtlar:

- `composer.json` → `require` bloğunda yalnızca PHP sürümü ve eklentileri var (`php >=7.3`, `ext-gd`, `ext-mbstring`, `ext-json`, `ext-hash`, `ext-pdo`). **Tek bir kütüphane bile yok.**
- `lib/vendor/composer/installed.json` → `"packages": []` (sıfır kurulu paket).
- `lib/vendor/` içinde sadece `autoload.php` var.

Cotonti **%100 ev yapımı (homegrown) bir PHP CMF**'tir. Composer yalnızca autoloader üretmek için kullanılıyor; DI container, ORM, HTTP kernel gibi modern bileşenler yok. İstek akışı: `index.php` → `system/common.php` (bootstrap) → ev yapımı `Router` (`e/m/n/a` parametreleri) → controller/include + hook tabanlı eklenti sistemi. Her şey global state'e dayanıyor (`$cfg/$usr/$env/$sys` + `Cot::` facade).

### Mimari Özet

| Bileşen | Açıklama |
|---------|----------|
| Giriş noktası | `index.php` (önyüz), `admin.php` (yönetim) |
| Bootstrap | `system/common.php` — config, DB, oturum, kullanıcı, CSRF |
| Yönlendirme | `system/router/Router.php` — `e` (extension), `m` (mode), `n`, `a` (action) |
| Veritabanı | `system/database.php` — PDO tabanlı `CotDB` sınıfı |
| Şablon motoru | `system/cotemplate.php` — CoTemplate (XTemplate) |
| Eklentiler | Hook sistemi (`cot_getextplugins`) + `system/extensions.php` |
| Yetkilendirme | `system/auth.php` — bitmask RBAC (`R/W/A/1-5`) |

---

## 2. Forum ve Page'de Bug / Güvenlik Açıkları — VAR

### 2.1 En Kritik Sistemik (Çekirdek) Zayıflıklar

| Önem | Bulgu | Konum |
|------|-------|-------|
| **Yüksek** | Parola hash'leme **SHA-256/MD5/SHA-1** (hızlı hash). bcrypt/argon2 yok → GPU brute-force'a açık | `functions.php` `cot_hash` |
| **Yüksek** | Kriptografik olmayan rastgelelik **`mt_rand()`** — tuz, token, şifre kurtarma kodları öngörülebilir | `cot_unique`, `cot_randomstring` |
| **Yüksek** | **Otomatik çıktı kaçışı yok** — XTemplate değişkenleri ham basar; `htmlspecialchars` unutulursa XSS | Şablon motoru geneli |
| **Orta-Yüksek** | **CSP / X-Frame-Options / nosniff başlıkları yok** — clickjacking + XSS hafifletmesi eksik | `cot_sendheaders` |
| **Orta** | Misafir CSRF token'ı `crc32(site_id)` ile **öngörülebilir** | `common.php:490` |
| **Orta** | Çerezlerde **`SameSite` özniteliği yok** | `common.php:135` |

#### Olumlu Güvenlik Yönleri

- POST'lara otomatik CSRF token enjeksiyonu (form'lara regex ile gizli `x` alanı)
- `httponly` çerezler varsayılan
- Oturum doğrulamasında HMAC-SHA1 + `secret_key`
- Hook yürütmesi dahil her yerde `cot_auth()` ince taneli RBAC
- PDO + parametreli sorgu altyapısı mevcut; `insert`/`update` otomatik kaçırma
- `register_globals` temizliği ve anti-hammer shield
- Çekirdekte `eval`/`exec`/`system` yok

---

### 2.2 Forum Modülü (`modules/forums/`)

#### Mimari

| URL örneği | Anlam |
|------------|-------|
| `index.php?e=forums` | Modül girişi → `modules/forums/forums.php` |
| `index.php?e=forums&m=sections` | Forum ana sayfa (varsayılan) |
| `index.php?e=forums&m=topics&s=KOD` | Bölümdeki konu listesi |
| `index.php?e=forums&m=posts&q=ID` | Konu mesajları |
| `index.php?e=forums&m=newtopic&s=KOD` | Yeni konu |
| `index.php?e=forums&m=editpost&s=...&q=...&p=...&x=TOKEN` | Mesaj düzenleme |
| `index.php?e=forums&a=newpost&...` | POST aksiyonları |
| `admin.php?m=forums` | Admin paneli istatistikleri |

`forums.php` `$m` değerine göre `inc/forums.{mode}.php` dosyasını yükler.

#### Bulgular

| Önem | Bulgu | Dosya | Satır |
|------|-------|-------|-------|
| **Yüksek** | `newpost` işleminde **`auth_write` kontrolü eksik** — salt-okunur kullanıcı doğrudan POST ile mesaj ekleyebilir | `inc/forums.posts.php` | 84–199 |
| **Yüksek** | `ForumsPostsControlService::delete()` → `cot_forums_resyncTopic()`'e **topic ID yerine post ID** geçiliyor (sayaç bozulur) | `inc/ForumsPostsControlService.php` | 39 |
| **Orta** | Bölüm moderatörü, `ft_cat = $s` doğrulanmadığı için **başka bölümdeki konuyu** kilitleyip/silebilir | `inc/forums.topics.php` | 139–202 |
| **Orta** | `editpost` güncellemede yetki/`edittimeout` **yeniden kontrol edilmiyor** | `inc/forums.editpost.php` | 44–53, 75–123 |
| **Orta** | `markall` (GET) ve form'larda **CSRF token yok** | `inc/forums.sections.php` | 43–46 |
| **Orta** | `fp_postername` ve `getItems` başlıkları **escape edilmeden** HTML'e yazılıyor (stored XSS) | `inc/forums.editpost.php`, `forums.posts.getItems.php` | 264, 87–96 |
| **Düşük** | `forums.trashcan.php` string interpolasyonlu sorgu | `forums.trashcan.php` | 37 |
| **Düşük** | Whosonline önbellek anahtarı uyumsuz (`sections_wv` vs `sections_vv`) | `plugins/whosonline/` | 20, 33 |
| **Düşük** | Ghost taşımada `ft_preview` SELECT'te eksik | `inc/forums.topics.php` | 64–68, 94 |
| **Düşük** | Hata yönlendirmesinde sabit `s=general` | `inc/forums.editpost.php` | 117–119 |

#### Forum Önerilen Öncelik Sırası

1. `newpost` öncesine `cot_block(Cot::$usr['auth_write'])` eklenmesi
2. `ForumsPostsControlService::delete()` içinde `fp_topicid` ile resync
3. Admin aksiyonlarında `ft_cat = $s` doğrulaması
4. `update` bloğunda yetki ve timeout yeniden kontrolü
5. XSS: `fp_postername`, `getItems` başlıkları, şablon çıktıları
6. CSRF: `markall` için token; formlara `cot_xg()` hidden alanı

---

### 2.3 Page Modülü (`modules/page/`)

#### Mimari

| Mod | Tetikleyici | Dosya |
|-----|-------------|-------|
| `main` | `id` veya `al` varsa | `inc/page.main.php` |
| `list` | kategori `c` veya varsayılan | `inc/page.list.php` |
| `add` | `m=add` | `inc/page.add.php` |
| `edit` | `m=edit&id=` | `inc/page.edit.php` |
| `counter` | `m=counter&a=views` | `inc/page.counter.php` |

**Admin:** `page.admin.php` (`?admin&m=page`)

#### Bulgular

| Önem | Bulgu | Dosya | Satır |
|------|-------|-------|-------|
| **Yüksek** | Sayfa **ekle/düzenle/sil (POST)** işlemlerinde CSRF token doğrulaması yok | `inc/page.edit.php`, `inc/page.add.php` | 45–86, 33–76 |
| **Yüksek** | Admin `cot_check_xp()` token'ı gerçekte doğrulamıyor | `page.admin.php` | 247–309 |
| **Orta** | **IDOR**: `?m=add&clone=ID` ile erişim yetkisi olmayan sayfanın içeriği forma kopyalanabilir | `inc/page.add.php` | 102–107 |
| **Orta** | Kategori değişiminde **hedef kategori yazma yetkisi** kontrol edilmiyor | `inc/page.edit.php` | 52–86 |
| **Orta** | `PageControlService::delete()` merkezi yetki kontrolü içermiyor | `inc/PageControlService.php` | 30–69 |
| **Orta** | `redir:` öneki ile **açık yönlendirme** (`//evil.com` gibi protocol-relative URL) | `inc/page.main.php` | 79–84 |
| **Düşük** | `LIST_CAT_DESCRIPTION` / `ALIAS` escape edilmiyor | `inc/page.list.php`, `inc/page.functions.php` | 297, 216 |
| **Düşük** | `cot_page_enum()` API'sinde ham `$order`/`$condition` | `inc/page.functions.php` | 926–933 |
| **Düşük** | Sayaç keyfi şişirilebilir | `inc/page.counter.php` | 17–25 |

#### Page CSRF Değerlendirmesi

| İşlem | Koruma | Durum |
|-------|--------|-------|
| Admin validate/unvalidate/delete (GET) | `cot_check_xg()` | ✓ |
| Admin toplu işlem (POST) | `cot_check_xp()` (admin'de zayıf) | ✗ |
| Sayfa ekle (POST) | `cot_shield_protect()` | ✗ (CSRF değil) |
| Sayfa düzenle (POST) | Yok | ✗ |
| Sayfa sil (POST) | Yok | ✗ |
| Sayfa sil (GET) | `cot_check_xg()` | ✓ |

#### Page Önerilen Öncelik Sırası

1. Tüm state-changing POST işlemlerine `cot_xp()` + `cot_check_xp()`; admin `cot_check_xp()` davranışını düzeltme
2. Klonlamada kaynak sayfa okuma yetkisi; düzenlemede hedef kategori yazma yetkisi; `PageControlService::delete()` içine yetki kontrolü
3. `redir:` için URL whitelist / `cot_url_check()` benzeri doğrulama
4. Sayaç endpoint'inde sayfa durumu kontrolü; şablon çıktılarında tutarlı escaping

---

### 2.4 SQL Injection Değerlendirmesi (Genel)

Her iki modülde de sorguların **çoğu parametreli/güvenli** (`cot_import` + `?`/`:named` placeholder). DB katmanı PDO tabanlı ve `insert()/update()` değerleri otomatik kaçırıyor. Ancak `query()` ham SQL'e izin verdiğinden ve çekirdeğin bazı yerlerinde string interpolasyon kullanıldığından sistem "varsayılan-güvenli" değil, **"geliştirici disiplinine bağlı güvenli"**.

---

## 3. Twig'e Geçiş — Mümkün ama Yüksek Maliyetli ve Ekosistem-Kıran

### 3.1 Mevcut Motor: CoTemplate (XTemplate)

- **Dosya:** `system/cotemplate.php` (~2100 satır)
- **Sınıflar:** `XTemplate`, `Cotpl_block`, `Cotpl_data`, `Cotpl_var`, `Cotpl_logical`, `Cotpl_loop`, `Cotpl_expr`
- **Derleme önbelleği:** Var — `serialize()` ile diske yazılır (`.idx`, `.tags` yan dosyaları)
- **Veri modeli:** Imperatif "push" modeli (`assign` → `parse` → `out`)

### 3.2 Sözdizimi Referansı

| CoTemplate | Twig | Uyum |
|------------|------|------|
| `{VAR}` | `{{ VAR }}` | Kolay |
| `{PHP.cfg.separator}` | `{{ cfg.separator }}` | Orta (global → context) |
| `<!-- IF/ELSE/ENDIF -->` | `{% if/else/endif %}` | Kolay |
| `<!-- FOR {k},{v} IN {SET} -->` | `{% for k,v in SET %}` | Kolay |
| `{FILE "..."}` | `{% include %}` | Orta |
| `{VAR\|phpFunc(args)}` | filtre/fonksiyon | **Zor** |
| `<!-- BEGIN -->` + `parse()` | `{% for %}` / `embed` | **Çok zor** |

### 3.3 Kullanım İstatistikleri

| Metrik | Değer |
|--------|-------|
| Toplam `.tpl` dosyası | ~101 |
| `new XTemplate` çağrısı | ~85+ dosya |
| `->assign()` çağrısı | Yüzlerce |
| `->parse()` çağrısı | ~150+ |
| `{PHP\|...}` callback'leri | ~50+ tpl içinde |
| `<!-- FOR -->` döngüsü | Yalnızca `tags.tpl` |

### 3.4 Asıl Blokerler (Şablonlar Değil, Mimari)

1. **`assign/parse/out` "push" modeli** — En büyük engel. CoTemplate'de döngüyü PHP kodu yönetir ve her satırı manuel `parse()` eder; Twig "pull" modelidir (veri tek context olarak verilir). Bu, **şablonları değil, yüzlerce PHP dosyasının kontrol akışını yeniden yazmak** demektir.

2. **`{PHP.*}` ile doğrudan `$GLOBALS` erişimi** — onlarca global açıkça context'e taşınmalı.

3. **`{VAR|anyPhpFunction()}` keyfi PHP çağrısı** — Twig güvenlik gereği izin vermez; her biri Twig extension olarak kaydedilmeli.

4. **Eklenti hook'ları dışarıdan `$t` nesnesine `assign/parse` yapar** — API yüzeyi yüzlerce PHP dosyası.

5. **Geriye dönük uyumluluk** — ~101 çekirdek `.tpl` + tüm 3. taraf eklenti/temalar kırılır.

### 3.5 Önerilen Yaklaşım

Tek seferlik tam dönüşüm yerine **çift-motor destekli kademeli geçiş**:

1. Dosya uzantısına göre (`.tpl` vs `.twig`) motor seçen loader
2. Sık callback'leri (`cot_url`, `htmlspecialchars`, `nf`) Twig extension olarak kaydetme
3. Global'leri Twig global'i yapma (`cfg`, `usr`, `L`, `R`)
4. Önce çekirdek → modüller → eklentiler sırası
5. `.tpl` desteğini birkaç ana sürüm boyunca koruma

**Gerçekçi değerlendirme:** Bu kozmetik bir iş değil; **çekirdek render katmanının baştan yazılması** seviyesinde. Yan fayda: Twig'in otomatik HTML escape'i, "otomatik çıktı kaçışı yok" XSS zayıflığını kökten çözer.

---

## 4. "Desteği Kapandı, Biz Geliştirebilir miyiz?" — EVET

### 4.1 Lisans

- **Lisans:** BSD-3-Clause (`composer.json` ve `License.txt`)
- Bu izin verici (permissive) bir özgür yazılım lisansıdır
- Fork'layabilir, değiştirebilir, hatta ticari ürüne dönüştürebilirsiniz
- Tek koşul: telif/lisans bildirimini korumak

### 4.2 Kaynak Kod

- **GitHub:** https://github.com/Cotonti/Cotonti
- Fork edip kendi sürüm hattınızı sürdürebilirsiniz

### 4.3 Teknik Uygunluk

Kod modern yönde ilerlemiş:

- PDO tabanlı veritabanı katmanı
- PSR-4 autoload
- Kısmi MVC controller'lar
- Repository/service katmanları (forum/page modüllerinde mevcut)

**Sonuç:** Geliştirilebilir bir taban var.

---

## 5. Önerilen Yol Haritası (Öncelik Sırasıyla)

### Faz 1 — Güvenlik (Acil)

1. `password_hash()` / `password_verify()` (argon2id/bcrypt) geçişi + login'de tembel rehash
2. `mt_rand` → `random_bytes` / `random_int`
3. Güvenlik başlıkları: CSP, X-Frame-Options, nosniff, SameSite çerez

### Faz 2 — Forum/Page Düzeltmeleri

1. `newpost` `auth_write` kontrolü
2. `delete()` resync ID hatası
3. CSRF token'larının tüm state-changing işlemlere uygulanması
4. `clone` IDOR ve `redir:` açık yönlendirme düzeltmeleri

### Faz 3 — Mimari Modernleşme (Orta Vade)

1. Daha fazla modülü repository/service + controller yapısına taşıma
2. Global state'i kademeli azaltma
3. Composer ile modern bağımlılıklar ekleme (opsiyonel)

### Faz 4 — Twig (Uzun Vade, Opsiyonel)

1. Çift-motor kademeli geçiş
2. Hem modernleşme hem otomatik XSS koruması sağlar

---

## 6. Özet Tablo

| Konu | Durum |
|------|-------|
| Symfony kullanımı | **Hayır** — %100 ev yapımı |
| Twig kullanımı | **Hayır** — CoTemplate (XTemplate) |
| Forum güvenlik açıkları | **Var** — 2 Yüksek, 4 Orta, 4 Düşük |
| Page güvenlik açıkları | **Var** — 2 Yüksek, 4 Orta, 4 Düşük |
| Çekirdek güvenlik zayıflıkları | **Var** — parola hash, mt_rand, XSS, güvenlik başlıkları |
| Twig'e geçiş | **Mümkün** — yüksek maliyet, kademeli yaklaşım önerilir |
| Geliştirme hakkı | **Evet** — BSD-3-Clause lisansı |
| Geliştirme fizibilitesi | **Uygun** — modernleşme yönünde ilerlemiş kod tabanı |

---

*Bu rapor salt okunur analiz modunda hazırlanmıştır. Düzeltmeler için kod değişikliği gereklidir.*
