# HCD - Smart Soil Analyzer Project

## Project Structure

```
HCD/
├── index.php              # Landing page
├── status.php             # Project status page
├── init.php               # Central initialization (defines BASE_PATH)
├── insert_data.php        # ESP32 data insertion endpoint
├── config/
│   └── db.php            # Database configuration
├── auth/
│   ├── login.php         # Login/Registration page
│   ├── logout.php        # Logout handler
│   ├── admin_panel.php   # Admin dashboard
│   └── login_old.php     # Legacy login
├── dashboard/
│   ├── dashboard.php     # Main dashboard
│   ├── crop.php          # Crop information
│   ├── crop_selection.php # Crop selection
│   ├── soil_select.php   # Soil selection
│   └── fertilizer_recommendation.php # Fertilizer recommendations
├── api/
│   ├── recommendation.php # Crop recommendations
│   ├── fertilizer.php    # Fertilizer data
│   ├── fetch.php         # Fetch sensor data
│   ├── receive.php       # Receive data endpoint
│   └── test.php          # Test endpoint
├── ai/                    # AI models and scripts
├── database/              # Database schema files
├── assets/
│   ├── style.css         # Stylesheets
│   └── images/           # Images
└── images/               # Product images

```

## Key Changes from Original Structure

1. **Centralized Configuration**: All database connections now use `init.php` which includes `config/db.php`
2. **Organized File Structure**: Files are organized into logical folders (auth, dashboard, api, etc.)
3. **Path References**: All includes use relative paths with `__DIR__` for portability

## Database Setup

The database is automatically created when files are first accessed. Default admin credentials:
- Username: `admin`
- Password: `admin`

## Running the Project

1. Place the entire HCD folder in your web server root (htdocs for XAMPP, www for WAMP)
2. Access via: `http://localhost/HCD/HCD/`
3. Login at: `http://localhost/HCD/HCD/auth/login.php`

## File Dependencies

All PHP files follow this pattern:
- **Root files** (index.php, insert_data.php): `require_once __DIR__.'/init.php'`
- **Dashboard files**: `require_once __DIR__.'/../init.php'`
- **API/Auth files**: `require_once __DIR__.'/../init.php'`
- **Database init**: Uses centralized connection from `config/db.php`

## Status Check

Visit `http://localhost/HCD/HCD/status.php` to verify the project is working correctly.
