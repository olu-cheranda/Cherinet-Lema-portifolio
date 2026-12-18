# ATELIER CHERINET LEMA: Portfolio Website

Art · Architecture · Visual Design. *Where Creativity Takes Form.*

A responsive portfolio with a public site and an admin CMS.

**Stack:** HTML5, CSS3, vanilla JavaScript, PHP 8, MySQL.

## Features
- Home, About, Projects (category filter, lightbox, previous/next), Services, Contact
- Contact form with spam protection, plus a WhatsApp button
- Admin: projects, gallery images, categories, services, messages, settings, PDF portfolio
- SEO: sitemap, canonical links, social sharing previews

## Run locally
1. Install XAMPP and start Apache and MySQL.
2. Put this folder in `C:\xampp\htdocs\Cherinet-Lema-Portfolio`.
3. In phpMyAdmin, import `database.sql`.
4. Copy `config/db.example.php` to `config/db.php` and fill in your values.
5. Check `BASE_URL` in `config/config.php`.
6. Open `http://localhost/Cherinet-Lema-Portfolio/`.
7. Create the admin at `/admin/setup.php`, then delete that file.

## Note
GitHub Pages cannot run PHP or MySQL. Host the live site on a PHP host.