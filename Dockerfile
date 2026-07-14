FROM php:8.3-fpm-alpine

# ติดตั้ง library ที่จำเป็นสำหรับคอมไพล์ extension บน Alpine (เช่น mbstring ต้องการ oniguruma)
RUN apk add --no-cache oniguruma-dev

# ติดตั้ง extensions ที่ Laravel 13 จำเป็นต้องใช้
# - mbstring: framework บังคับใช้ (composer.json ระบุ ext-mbstring)
# - pdo, pdo_mysql: เชื่อมต่อฐานข้อมูล MySQL บน Aiven
# - bcmath: ใช้โดย Laravel/Sanctum ในการคำนวณเลขทศนิยมความแม่นยำสูง
RUN docker-php-ext-install pdo pdo_mysql bcmath mbstring

# ติดตั้ง Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# คัดลอกโค้ดโปรเจกต์
COPY . .

# ติดตั้ง Dependencies สำหรับ Production (ไม่รวม require-dev เช่น phpunit, pail)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# ตั้งสิทธิ์โฟลเดอร์สำหรับ Laravel (ใช้ -R ตัวใหญ่ = Recursive เท่านั้น บน Alpine ตัวเล็ก -r ใช้ไม่ได้)
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

EXPOSE 80

# รัน Migration อัตโนมัติทุกครั้งที่ Container เริ่มทำงาน (ทั้งตอน Deploy ใหม่ และตอนตื่นจาก Sleep Mode บน Free Tier)
# แล้วค่อยเริ่ม Web Server ต่อ (ใช้ artisan serve แทน Nginx+PHP-FPM เพื่อความง่ายบน Free Tier)
# หมายเหตุ: ถ้า migrate ล้มเหลว container จะไม่ start และ Render จะโชว์ error ใน Logs ทันที
# ห้ามใส่ db:seed ไว้ในบรรทัดนี้ เพราะจะรันซ้ำทุกครั้งที่ container เริ่ม ทำให้ข้อมูลซ้ำ/ชนกับ unique constraint
CMD ["sh", "-c", "php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=80"]