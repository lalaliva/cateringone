# LUXE DINING - Premium Food Ordering System

## 🍽️ Sistem Pemesanan Makanan Online Luxury

Website pemesanan makanan online dengan desain luxury dan minimalis, menggunakan PHP dan MySQL dengan UI/UX yang elegant seperti brand premium.

## ✨ Fitur Utama

### Frontend Features:
- **Desain Luxury Minimalis** - Palet warna gold & dark dengan tipografi premium
- **Responsive Design** - Tampil sempurna di desktop dan mobile
- **Dynamic Menu** - Filter berdasarkan kategori makanan
- **Shopping Cart** - Real-time cart dengan update quantity
- **Smooth Animations** - Hover effects dan micro-interactions premium
- **Modern UI Components** - Glass morphism dan contemporary design

### Backend Features:
- **Admin Dashboard** - Panel admin untuk kelola pesanan dan produk
- **Order Management** - Sistem tracking status pesanan
- **Database Integration** - MySQL dengan struktur relational
- **API Endpoints** - RESTful API untuk frontend-backend communication
- **Security Features** - Input sanitization dan SQL injection protection

### Admin Panel:
- **Dashboard Overview** - Statistik real-time
- **Order Management** - Kelola status pesanan
- **Product Management** - CRUD produk menu
- **Customer Management** - Data pelanggan
- **Reports & Analytics** - Laporan penjualan

## 🚀 Instalasi

### Persyaratan Sistem:
- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau MariaDB 10.3+
- Apache/Nginx web server
- Web browser modern

### Langkah Instalasi:

#### 1. Clone atau Download Project
```bash
git clone https://github.com/username/luxe-dining.git
cd luxe-dining
```

#### 2. Setup Database
1. Buat database baru di MySQL:
```sql
CREATE DATABASE luxe_dining CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Update konfigurasi database di `config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'luxe_dining');
```

#### 3. Install Database & Sample Data
Akses `setup.php` melalui browser:
```
http://localhost/luxe-dining/setup.php
```

Atau jalankan setup manual:
```bash
php setup.php
```

#### 4. Set Permissions (Linux/Mac)
```bash
chmod 755 -R .
chmod 644 config.php
```

#### 5. Configure Web Server

**Apache (.htaccess sudah disediakan):**
- Pastikan mod_rewrite aktif
- AllowOverride All untuk directory

**Nginx:**
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
    fastcgi_index index.php;
    include fastcgi_params;
}
```

## 🎯 Penggunaan

### Akses Website:
- **Main Website:** `http://localhost/luxe-dining/`
- **Admin Panel:** `http://localhost/luxe-dining/admin/`

### Default Admin Login:
- **Username:** admin
- **Password:** admin123

### Struktur File:
```
luxe-dining/
├── config.php              # Database configuration
├── setup.php              # Database setup & sample data
├── index.php               # Main website
├── .htaccess              # Apache configuration
├── api/
│   ├── products.php       # Products API endpoint
│   └── orders.php         # Orders API endpoint
├── admin/
│   ├── login.php          # Admin login
│   ├── dashboard.php      # Admin dashboard
│   └── orders.php         # Orders management
└── README.md              # This file
```

## 🛠️ Konfigurasi

### Database Tables:
- **products** - Menu items
- **orders** - Customer orders
- **order_items** - Order details
- **admin_users** - Admin accounts

### API Endpoints:
- `GET /api/products.php` - Get menu items
- `POST /api/orders.php` - Create new order
- `PUT /api/orders.php` - Update order status
- `GET /api/orders.php?code=ORDER_CODE` - Get order details

### Environment Variables:
Edit `config.php` untuk konfigurasi:
```php
// Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'luxe_dining');
```

## 🎨 Customization

### Brand Colors:
Edit CSS variables di file HTML/PHP:
```css
:root {
    --primary-gold: #D4AF37;
    --dark-bg: #0A0A0A;
    --light-gray: #F8F8F8;
}
```

### Menu Items:
Tambah produk melalui admin panel atau database:
```sql
INSERT INTO products (name, description, price, category, image) 
VALUES ('New Dish', 'Description', 100000, 'main', '🍽️');
```

## 🔧 Development

### Local Development:
```bash
# Start PHP development server
php -S localhost:8000

# Or use XAMPP/MAMP/WAMP
```

### Production Deployment:
1. Upload files ke server
2. Update `config.php` dengan database production
3. Run `setup.php` sekali
4. Set proper file permissions
5. Configure SSL certificate

## 📱 Mobile Responsive

Website sudah dioptimasi untuk:
- ✅ Desktop (1200px+)
- ✅ Tablet (768px - 1199px)
- ✅ Mobile (320px - 767px)

## 🔒 Security Features

- Input sanitization
- SQL injection protection
- XSS prevention
- CSRF protection (session-based)
- Secure headers (.htaccess)
- Admin authentication

## 🚀 Performance

### Optimizations:
- Gzip compression
- Static file caching
- Optimized database queries
- Minimal JavaScript
- CSS minification ready

### Speed Tips:
- Enable OPcache untuk PHP
- Use CDN untuk static assets
- Configure browser caching
- Optimize database indexes

## 📞 Support

### Common Issues:

**Database Connection Error:**
- Check database credentials in `config.php`
- Ensure MySQL service is running
- Verify database exists

**Admin Login Issues:**
- Default: admin / admin123
- Reset via database if needed

**File Permissions:**
- Set proper permissions (755 for folders, 644 for files)
- Ensure web server can read files

### Tech Stack:
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Backend:** PHP 7.4+, MySQL 5.7+
- **Framework:** Pure PHP (no framework dependencies)
- **Design:** Custom CSS with modern aesthetics

## 📄 License

This project is created for educational and commercial use. Feel free to modify and distribute.

## 🤝 Contributing

1. Fork the repository
2. Create feature branch
3. Commit changes
4. Push to branch
5. Create Pull Request

---

**Created with ❤️ for premium food delivery experience**

Untuk pertanyaan atau support, silakan buat issue di repository atau hubungi developer.