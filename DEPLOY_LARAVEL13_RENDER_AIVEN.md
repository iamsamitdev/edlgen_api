# 🚀 ขั้นตอนการ Deploy Laravel 13 บน Render + MySQL บน Aiven (Free Tier)

คู่มือสรุปขั้นตอนการนำโปรเจกต์ Laravel 13 ขึ้นระบบ Cloud ของ Render ร่วมกับฐานข้อมูล MySQL ของ Aiven โดยใช้แพ็กเกจฟรี 100%

---

## 🛠️ Step 1: เตรียมโปรเจกต์ Laravel 13 บนเครื่อง

### 1.1 สร้างไฟล์ `Dockerfile`

สร้างไฟล์ชื่อ `Dockerfile` (ไม่มีนามสกุลไฟล์) ไว้ที่โฟลเดอร์นอกสุด (Root Directory) ของโปรเจกต์:

```dockerfile
FROM php:8.3-fpm-alpine

# ติดตั้ง library ที่จำเป็นสำหรับคอมไพล์ extension บน Alpine (เช่น mbstring ต้องการ oniguruma)
RUN apk add --no-cache oniguruma-dev

# ติดตั้ง PHP extensions ที่ Laravel 13 จำเป็นต้องใช้ (composer.json ของโปรเจกต์นี้ระบุ ext-mbstring ไว้)
RUN docker-php-ext-install pdo pdo_mysql bcmath mbstring

# ติดตั้ง Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# คัดลอกโค้ดโปรเจกต์ทั้งหมด
COPY . .

# ติดตั้ง Dependencies สำหรับ Production (ไม่รวม require-dev)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# ตั้งสิทธิ์โฟลเดอร์สำหรับ Laravel Storage และ Cache (-R ตัวใหญ่เท่านั้น)
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

EXPOSE 80

# รัน Migration อัตโนมัติทุกครั้งที่ container เริ่มทำงาน แล้วค่อยเริ่ม Web Server ต่อ
# (ตอน Deploy ใหม่ และตอนตื่นจาก Sleep Mode บน Free Tier) - ไม่ต้องเข้า Shell มา migrate เองอีกต่อไป
CMD ["sh", "-c", "php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=80"]
```

> ⚠️ **ข้อควรระวัง:** ห้ามใช้ `chown -r` (ตัว r เล็ก) เพราะ BusyBox ของ Alpine รองรับเฉพาะ `-R` (ตัวใหญ่) แบบเดียวกับ Linux ทั่วไป ถ้าพิมพ์ผิดตัวเล็กจะได้ error `chown: unrecognized option` และ build ล้มเหลวทันที

> 📌 **ทำไมให้ migrate รันใน Docker เลย:** เดิมทีคู่มือนี้ให้เข้า Render Shell มา `php artisan migrate --force` เองหลัง Deploy ซึ่งต้องจำทำทุกครั้งและมีโอกาสลืม จึงย้ายมาผูกไว้กับคำสั่งเริ่มต้น Container ใน `CMD` แทน ข้อดีคือ Schema จะอัปเดตอัตโนมัติทุกครั้งที่ Deploy หรือ container ตื่นจาก Sleep Mode โดยไม่ต้องทำอะไรเพิ่ม ข้อควรรู้คือ **ห้ามใส่ `db:seed` ต่อในบรรทัดนี้** เพราะ Seeder ของโปรเจกต์นี้ (`PowerPlantSeeder`, `DatabaseSeeder`) ไม่ได้เช็คข้อมูลซ้ำก่อน insert ถ้ารันทุกครั้งที่ container start จะได้ข้อมูลโรงไฟฟ้าซ้ำและ `users.email` ชนกับ unique constraint จน error - การ seed ข้อมูลตัวอย่างจึงยังต้องสั่งเองครั้งเดียวผ่าน Render Shell (ดู Step 5)

### 1.2 ดันโค้ดขึ้น GitHub

- สร้างคลังเก็บโค้ด (Repository) บน GitHub (ตั้งเป็น Private ได้)
- ดันโค้ดโปรเจกต์ทั้งหมด รวมถึงไฟล์ `Dockerfile` ขึ้นไปบน GitHub

---

## 🗄️ Step 2: ดึงข้อมูลเชื่อมต่อฐานข้อมูลจาก Aiven MySQL

1. เข้าสู่ระบบ **[Aiven.io](https://aiven.io)**
2. สร้างบริการใหม่: กด **Create service** -> เลือก **MySQL** -> เลือกแพ็กเกจ **Free Tier**
3. รอจนสถานะเปลี่ยนเป็น **Running** จากนั้นคัดลอกข้อมูลในหัวข้อ **Connection info** เก็บไว้:
    - **Host:** (เช่น `mysql-xxxxxxxx-yourproject.aivencloud.com`)
    - **Port:** (เช่น `27000`)
    - **User:** `avnadmin`
    - **Password:** _(รหัสผ่านที่ระบบสร้างให้)_
    - **Database:** `defaultdb`
    - **CA Certificate (ca.pem):** ดาวน์โหลดจากปุ่ม **CA Certificate** ในหน้าเดียวกัน (Aiven บังคับเชื่อมต่อผ่าน SSL เสมอ)

---

## 🌐 Step 3: ตั้งค่าและสร้าง Web Service บน Render

1. เข้าสู่ระบบ **[Render.com](https://render.com)**
2. กดปุ่ม **New +** (มุมขวาบน) -> เลือก **Web Service**
3. เลือก **Connect a repository** และเลือกโปรเจกต์ Laravel จาก GitHub ของคุณ
4. ตั้งค่าหน้าแรกดังนี้:
    - **Name:** ตั้งชื่อแอปพลิเคชันของคุณ
    - **Language:** เลือก **Docker** (ระบบจะตรวจเจอ Dockerfile อัตโนมัติ)
    - **Instance Type:** เลือก **Free**

---

## 🔑 Step 4: ตั้งค่า Environment Variables (.env) บน Render

ในหน้าตั้งค่าเดิม ให้เลื่อนลงมาที่หัวข้อ **Environment Variables** หรือกด **Add Environment Variable** เพื่อใส่ค่าคอนฟิกเหล่านี้:

| Key                 | Value                                  | หมายเหตุ                                                             |
| :------------------ | :------------------------------------- | :------------------------------------------------------------------- |
| `APP_ENV`           | `production`                           | รันระบบในโหมดใช้งานจริง                                              |
| `APP_KEY`           | _คัดลอกมาจากไฟล์ .env ในเครื่องของคุณ_ | คีย์หลักประจำแอป (เช่น `base64:xxx...`)                              |
| `APP_DEBUG`         | `false`                                | ปิดการแสดง Code Error เพื่อความปลอดภัย                               |
| `DB_CONNECTION`     | `mysql`                                | ระบุชนิดฐานข้อมูลเป็น MySQL                                          |
| `DB_HOST`           | _ค่า Host ที่ได้จาก Aiven_             | เช่น `mysql-xxxxxxxx-yourproject.aivencloud.com`                     |
| `DB_PORT`           | _ค่า Port ที่ได้จาก Aiven_             | เช่น `27000`                                                         |
| `DB_DATABASE`       | `defaultdb`                            | ชื่อฐานข้อมูลเริ่มต้นของ Aiven                                       |
| `DB_USERNAME`       | `avnadmin`                             | ชื่อผู้ใช้เริ่มต้นของ Aiven                                          |
| `DB_PASSWORD`       | _รหัสผ่านที่ได้จาก Aiven_              | รหัสผ่านฐานข้อมูล                                                    |
| `MYSQL_ATTR_SSL_CA` | `/var/www/ca.pem`                      | Path ของไฟล์ CA Certificate (ดู Step 5.1) — Aiven บังคับใช้ SSL เสมอ |
| `APP_URL`           | `https://your-app.onrender.com`        | ใส่ URL จริงที่ Render สร้างให้ (ดูได้หลัง Deploy ครั้งแรก)          |

_เมื่อใส่ครบถ้วนแล้ว ให้กดปุ่ม **Create Web Service** เพื่อเริ่มกระบวนการ Build_

> 📌 **เรื่อง SSL กับ Aiven MySQL:** โปรเจกต์นี้ใช้ `config/database.php` มาตรฐานของ Laravel ซึ่งอ่านค่า `MYSQL_ATTR_SSL_CA` มาใส่เป็น PDO Option ให้อัตโนมัติอยู่แล้ว สิ่งที่ต้องทำเพิ่มคือนำไฟล์ `ca.pem` ที่ดาวน์โหลดจาก Aiven มาวางไว้ที่ root ของโปรเจกต์ก่อน commit ขึ้น GitHub (Dockerfile มีคำสั่ง `COPY . .` อยู่แล้ว จึงถูกคัดลอกเข้า image ให้โดยอัตโนมัติที่ path `/var/www/ca.pem`) แล้วตั้งค่า Environment Variable `MYSQL_ATTR_SSL_CA=/var/www/ca.pem` ตามตารางด้านบน

---

## ⚡ Step 5: ตรวจสอบ Migration (อัตโนมัติ) + ใส่ข้อมูลตัวอย่างด้วย Seeder (manual)

ตั้งแต่ Step 1.1 คำสั่ง `php artisan migrate --force` ถูกผูกไว้กับ `CMD` ของ Dockerfile แล้ว ดังนั้น**ไม่ต้องเข้า Shell มา migrate เองอีก** ทุกครั้งที่ Deploy สำเร็จและ container เริ่มทำงาน โครงสร้างตารางจะถูกสร้าง/อัปเดตบน Aiven MySQL ให้อัตโนมัติ

สิ่งที่ยังต้องทำเองผ่าน **Shell** (ครั้งเดียวพอ) คือการใส่ข้อมูลตัวอย่าง เพราะ Seeder ของโปรเจกต์นี้รันซ้ำแล้วข้อมูลจะซ้ำ/ชนกัน จึงตั้งใจไม่ให้รันอัตโนมัติทุกครั้ง:

1. รอจนสถานะบน Render ขึ้นสีเขียว **Live** แล้วดูที่แท็บ **Logs** ว่าเห็นบรรทัด migrate สำเร็จ (เช่น `Migrating: ...` ตามด้วย `Migrated: ...`) ก่อน
2. ที่เมนูด้านซ้ายของ Render เลือกหัวข้อ **Shell** แล้วพิมพ์:
    ```bash
    php artisan db:seed --force
    ```
    (ใส่ผู้ใช้ทดสอบ `engineer@edlgen.la` และโรงไฟฟ้าจำลอง 5 แห่งพร้อมค่าการอ่านย้อนหลัง — **ห้าม**ใช้ `migrate:fresh --seed` บนฐานข้อมูล Production เพราะคำสั่ง fresh จะลบตารางเดิมทั้งหมดก่อน)
3. ถ้าต้อง Deploy ใหม่ในอนาคตและมี Migration ไฟล์เพิ่ม ก็ไม่ต้องทำอะไรเพิ่มเติม เพราะ `CMD` จะรัน migrate ให้เองทุกครั้งตามข้อ 1

---

## ⚠️ ข้อจำกัดของแพลนฟรีที่ต้องระวัง

- **เซิร์ฟเวอร์หลับ (Sleep Mode):** หากไม่มีผู้ใช้งานเข้าเว็บนานเกิน 15 นาที Render จะปิดตัวเองชั่วคราว การเข้าเว็บครั้งต่อไปจะใช้เวลาปลุกเซิร์ฟเวอร์ประมาณ 30-50 วินาที
- **พื้นที่เก็บไฟล์ชั่วคราว:** การอัปโหลดไฟล์ผ่าน `Laravel Storage` บน Render แพลนฟรี ไฟล์จะหายไปเมื่อเซิร์ฟเวอร์สั่ง Restart แนะนำให้ใช้บริการภายนอก เช่น **Cloudinary** หรือ **AWS S3** ในการเก็บรูปภาพ/ไฟล์ถาวร

---

## 🐞 Troubleshooting เฉพาะโปรเจกต์นี้

- **`Class "App\Http\Controllers\Api\V1\...Controller" not found` หลัง Deploy:** เครื่องพัฒนา Windows/macOS มองชื่อไฟล์แบบไม่สนตัวพิมพ์เล็ก-ใหญ่ (Case-insensitive) แต่ Container บน Render รันบน Alpine Linux ซึ่ง**สนตัวพิมพ์เล็ก-ใหญ่**ของชื่อโฟลเดอร์/ไฟล์เสมอ โปรเจกต์นี้มีโฟลเดอร์ Controller อยู่ที่ `app/Http/Controllers/api/v1/` (ตัวเล็ก) แต่ไฟล์ประกาศ `namespace App\Http\Controllers\Api\V1;` (ตัวใหญ่) ถ้า Deploy แล้วเจอ error นี้ ให้แก้ให้ตรงกันทั้ง 3 จุด: ชื่อโฟลเดอร์จริง, `namespace` ที่ประกาศในไฟล์ Controller, และ `use ...Controller;` ใน `routes/api.php`
- **`SQLSTATE[HY000] [2002] ... SSL connection error` / Deploy ค้างที่สถานะ "Deploy failed":** เพราะ `migrate` รันอัตโนมัติใน `CMD` แล้ว ถ้า SSL ผิดพลาด container จะไม่ start เลย ให้ดูสาเหตุที่แท็บ **Logs** ก่อนเสมอ ปกติแปลว่ายังไม่ได้ตั้งค่า `MYSQL_ATTR_SSL_CA` หรือไฟล์ `ca.pem` ไม่ถูกคัดลอกเข้า image (ดู Step 4)
- **Container ขึ้น "Deploy failed" เพราะ Migration ไฟล์มีปัญหา:** เนื่องจาก migrate ผูกกับ `CMD` ทุกครั้งที่ start ถ้ามี Migration ใดพังกลางทาง แอปทั้งตัวจะไม่ขึ้นเลย (ต่างจากตอนรันมือที่แก้แล้วลองใหม่ได้ทันที) ให้แก้ไฟล์ Migration ที่ผิดแล้ว push โค้ดใหม่เพื่อ Deploy ซ้ำ
- **`composer install` ล้มเหลวเพราะ `ext-mbstring` หายไป:** อิมเมจ `php:8.3-fpm-alpine` ไม่มี `mbstring` มาให้ตั้งแต่ต้น ต้องติดตั้งผ่าน `docker-php-ext-install mbstring` ร่วมกับ `apk add oniguruma-dev` ก่อนเสมอ (แก้ไว้ใน `Dockerfile` แล้ว)
