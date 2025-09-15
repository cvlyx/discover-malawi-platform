# Discover Malawi Platform

A comprehensive digital tourism and artisan marketplace platform showcasing Malawi's rich cultural heritage, connecting tourists with authentic experiences while supporting local communities and artists.

## 🌟 Overview

**Discover Malawi** is a dual-purpose platform that serves as both a tourism hub and artisan marketplace, designed to:
- Showcase Malawi's natural beauty, cultural sites, and adventure activities
- Provide local artisans with digital storefronts for authentic crafts and handmade products
- Support sustainable tourism and create economic opportunities for local communities

## 🚀 Features

### **Tourism Hub**
- Curated experience listings with detailed descriptions and booking
- Interactive experience details with reviews and ratings
- Advanced search and filtering by location, category, and price
- User booking management and order tracking

### **Artisan Marketplace**
- Product catalog with high-quality images and descriptions
- Artist profiles with verification badges and portfolios
- Shopping cart and wishlist functionality
- Secure checkout and payment processing

### **User Management**
- Multi-role system (tourists, artisans, admins)
- Profile picture upload with live preview
- Artist dashboard with sales analytics and inventory management
- Admin panel for platform oversight

### **Modern UI/UX**
- Responsive design with glassmorphism effects
- Gradient backgrounds and smooth animations
- Mobile-first approach with Tailwind CSS
- Interactive elements with hover effects and transitions

## 📋 Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server (XAMPP recommended for development)
- Node.js (for Tailwind CSS compilation)

## 🛠️ Installation

1. Clone the repository:
```bash
git clone https://github.com/yourusername/discover-malawi-platform.git
cd discover-malawi-platform
```

2. Set up the database:
```bash
# Import the database schema
mysql -u root -p < database/schema.sql

# Import sample data (optional)
mysql -u root -p < database/sample_data.sql
```

3. Configure the application:
```bash
# Copy and edit the configuration file
cp config/config.php.example config/config.php
# Update database credentials and other settings
```

4. Install frontend dependencies:
```bash
npm install
```

5. Build CSS for production:
```bash
npm run build:css
```

## 📁 Project Structure

```
discover-malawi-platform/
├── admin/              # Admin panel pages
├── api/               # API endpoints for AJAX requests
├── auth/              # Authentication pages (login, signup)
├── config/            # Configuration files
├── css/               # Stylesheets (Tailwind CSS)
├── database/          # SQL schema and sample data
├── includes/          # Shared components (header, footer)
├── js/                # JavaScript files
├── pages/             # Main application pages
├── public/            # Public assets
├── uploads/           # User-uploaded files
│   ├── products/      # Product images
│   └── profiles/      # Profile pictures
├── index.php          # Application entry point
└── README.md          # This file
```

## 🎨 Styling & Design

This project uses **Tailwind CSS** with custom enhancements:
- Glassmorphism design with backdrop blur effects
- Gradient backgrounds and text effects
- Custom animation classes for smooth transitions
- AOS (Animate On Scroll) library integration

## 🧩 Configuration

Edit `config/config.php` to customize:
- Database connection settings
- File upload paths and limits
- Application URLs and paths
- Email settings for notifications

## 📦 Build for Production

Build the CSS for production:

```bash
npm run build:css
# or
yarn build:css
```

## 📱 Responsive Design

The platform is built with responsive design using Tailwind CSS breakpoints:

- `sm`: 640px and up (tablets)
- `md`: 768px and up (small laptops)
- `lg`: 1024px and up (desktops)
- `xl`: 1280px and up (large screens)
- `2xl`: 1536px and up (extra large screens)

## 🚀 Deployment

1. Upload files to your web server
2. Import the database schema and sample data
3. Configure your web server to point to the project directory
4. Update `config/config.php` with production settings
5. Set proper file permissions for the `uploads/` directory

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 🙏 Acknowledgments

- Built with PHP, MySQL, and Tailwind CSS
- Inspired by Malawi's rich cultural heritage and artisan community
- Designed to support sustainable tourism and local economic development
