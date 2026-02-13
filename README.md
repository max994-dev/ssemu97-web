### SSEMU Web

This repository contains the web frontend for the SSEMU project. It is a PHP-based application intended to be served by Apache (or a compatible web server) with PHP support enabled.

### Requirements

- PHP 7.4+ (or later)
- Web server with PHP support (e.g. Apache, Nginx + PHP-FPM)
- MySQL/MariaDB or compatible database (if configured)

### Project Structure

- `app/` – Core application PHP code and logic.
- `assets/` – CSS, JavaScript, images, and other static assets.
- `ajax/` – AJAX endpoints used by the frontend.
- `client_launcher/` – Client launcher–related scripts and assets.
- `config/` – Configuration files (environment-specific settings).
- `data/` – Data files or generated content.
- `mods/` – Modules or extensions for the application.
- `resources/` – Additional resources (templates, language files, etc.).
- `tools/` – Utility scripts and maintenance tools.
- `index.php` – Main entry point for the web application.
- `.htaccess` – Apache configuration overrides.
- `config.php` – Main configuration file (database, paths, etc.).

### Getting Started (Local Development)

1. **Clone the repository**

   ```bash
   git clone https://github.com/your-org/ssemu97-web.git
   cd ssemu97-web
   ```

2. **Configure your web server**

   - Point your VirtualHost / site root to this directory.
   - Ensure `.htaccess` is enabled (e.g. `AllowOverride All` for Apache).

3. **Create configuration**

   - Copy any example configuration files from `config/` if present.
   - Edit `config.php` to set:
     - Database host, name, user, and password.
     - Base URL and paths.

4. **Set permissions**

   - Ensure the web server user has read access to the project files.
   - If any directories need write access (logs, cache, uploads), update their permissions accordingly.

5. **Open in browser**

   Visit your configured host (e.g. `http://localhost/` or your virtual host domain) to access the SSEMU web interface.

### Production Deployment Notes

- Disable display of PHP errors in production and log them instead.
- Restrict access to admin or tool scripts in `tools/` if needed.
- Keep `config.php` and other sensitive files outside of version control or secured with proper permissions.

### Contributing

- Fork the repository and create a feature branch for your changes.
- Follow existing coding style in `app/` and related PHP files.
- Submit a pull request with a clear description of your changes.

### License

Add your project license information here (e.g. MIT, GPL, proprietary). If the project already has a license file, reference it in this section.