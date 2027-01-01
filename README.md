# رفاه‌یار (RefahYar) — قالب سامانه خدمات رفاهی سازمانی

![WordPress 6+](https://img.shields.io/badge/WordPress-6%2B-21759B) ![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777BB4) ![License: GPL v2](https://img.shields.io/badge/License-GPLv2-blue)

قالب اختصاصی وردپرس برای سامانه خدمات رفاهی سازمانی؛ با صفحه اصلی تعاملی، داشبورد منابع انسانی و مجموعه کامل ماژول‌های خدماتی اعضا.

![نمای صفحه اصلی قالب رفاه‌یار](docs/screenshots/home.png)

## امکانات

### فرانت‌اند و تجربه کاربری
- صفحه اصلی ماژولار با بخش‌های قابل تنظیم از سفارشی‌ساز وردپرس (Customizer)
- حالت روشن و تیره با ذخیره انتخاب کاربر
- تب‌های تعاملی طرح‌ها، انیمیشن اسکرول و شمارنده آمار
- کاملاً راست‌چین (RTL) و موبایل‌فرست
- فونت‌های فارسی محلی (وزیرمتن و ساحل)؛ بدون وابستگی به CDN یا اینترنت بین‌الملل

### ماژول‌های اختصاصی

| ماژول | شرح |
|---|---|
| داشبورد منابع انسانی (HR) | کارتابل کارکنان، مدیریت اعضا و عملیات سازمان با کنترل دسترسی سمت سرور و لاگ فعالیت |
| تسهیلات و خرید اقساطی | ثبت و بررسی درخواست، جدول اقساط و پیگیری وضعیت اعضا |
| خدمات خودرو | فرم درخواست و احراز هویت، مدیریت اسناد و آرشیو استان/شهر |
| بیمه و سلامت | معرفی مراکز درمانی طرف قرارداد و فرایندهای بیمه تکمیلی |
| نظرسنجی و پیامک | فرم‌های مرحله‌ای، گزارش‌گیری آماری و درایور پیامک قابل تنظیم از پنل |
| اخبار و رویدادهای ورزشی | سامانه خبر با تصویر و ویدئو، المپیاد و رویدادهای سازمانی |
| افراد و مدیریت دسترسی | سطوح دسترسی، پروفایل و گیت ورود اعضا |

## اسکرین‌شات‌ها

| صفحه اصلی | داشبورد کارکنان |
|---|---|
| ![صفحه اصلی](docs/screenshots/home.png) | ![داشبورد کارکنان](docs/screenshots/dashboard.png) |

| فهرست خدمات | ورود کارکنان |
|---|---|
| ![خدمات](docs/screenshots/services.png) | ![ورود کارکنان](docs/screenshots/login.png) |

> **پیش‌نمایش استاتیک:** پوشه `preview/` شامل نسخه چندصفحه‌ای نمایشی از طراحی قالب است (صفحه اصلی، خدمات، جزئیات خدمات، طرح‌های ویژه، داشبورد، اخبار، درباره ما و ورود). فایل `preview/index.html` را در مرورگر باز کنید. توجه: پیش‌نمایش، نمایش طراحی است؛ قالب واقعی یک پوسته وردپرس است و برای اجرا باید روی وردپرس نصب شود.

## نصب روی وردپرس

1. فایل ZIP قالب را از پیشخوان وردپرس در مسیر **نمایش ← پوسته‌ها ← افزودن پوسته ← بارگذاری پوسته** آپلود و فعال کنید.
2. متن‌ها، لوگو و اطلاعات تماس را از بخش **سفارشی‌ساز** ویرایش کنید؛ مقادیر پیش‌فرض نسخه نمونه، ساختگی‌اند.
3. اطلاعات سامانه پیامک (در صورت نیاز) را فقط از پنل تنظیمات قالب وارد کنید؛ در کد هیچ اطلاعات اتصال واقعی وجود ندارد.

## نیازمندی‌ها

- وردپرس ۶ به بالا
- PHP ‏7.4 به بالا

## ساختار پروژه

```
refahyar/
├── assets/            # CSS، JS، فونت‌های محلی و تصاویر قالب
├── inc/               # منطق قالب و ماژول‌ها (HR، تسهیلات، خودرو، بیمه، نظرسنجی، اخبار…)
├── template-parts/    # بخش‌های صفحه اصلی و درباره ما
├── docs/screenshots/  # اسکرین‌شات‌های مخزن
├── preview/           # پیش‌نمایش استاتیک چندصفحه‌ای (طراحی)
├── functions.php      # بارگذاری قالب و هوک‌ها
├── style.css          # هدر قالب (نسخه 1.0.0)
└── screenshot.png     # تصویر نمایشی قالب در پیشخوان وردپرس
```

## نکته درباره داده‌ها

این مخزن، نسخه نمایشی/پورتفولیوی قالب است: هیچ داده واقعی کاربر، رمز عبور، کلید API یا اطلاعات اتصال در آن وجود ندارد و همه نام‌ها، اعداد و اطلاعات تماس ساختگی‌اند.

## لایسنس

GNU General Public License v2 یا بالاتر — متن کامل در فایل [`LICENSE`](LICENSE) آمده است.

## سازنده

**محمد میعاد یزدی** — برنامه‌نویس PHP/Laravel و Python

---

## English summary

**RefahYar** is a custom WordPress theme for an organizational welfare-services portal: an interactive RTL front page (light/dark modes, animated tabs and counters), an HR employee dashboard, and dedicated modules for installments & loans, vehicle services, supplementary insurance & health, surveys & SMS, news, and sports events. All fonts are bundled locally; no external CDN is required. This repository is a clean portfolio/demo release — all data is fictional sample data and no real credentials are included.

- **Stack:** WordPress 6+, PHP 7.4+, vanilla JS, bundled Persian fonts (Vazirmatn & Sahel)
- **Install:** Upload the theme ZIP via WordPress → Appearance → Themes → Add New
- **Static preview:** open `preview/index.html`
- **License:** GPL-2.0-or-later
